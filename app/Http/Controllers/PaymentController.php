<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\UpdatePaymentRequest;
use App\Models\IplPayment;
use App\Models\Resident;
use App\Services\IplBillingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly IplBillingService $billingService,
    ) {}

    public function index(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $allFilteredPayments = $query->get();
        $filteredTotal = (int) $allFilteredPayments->sum('amount');
        $filteredCount = $allFilteredPayments->count();

        $groupedTransfers = $this->billingService->groupPaymentsIntoTransfers($allFilteredPayments);
        $filteredTransferCount = $groupedTransfers->count();

        $requestedPerPage = (int) $request->query('per_page', 15);
        $perPage = in_array($requestedPerPage, [15, 25, 50, 100], true) ? $requestedPerPage : 15;
        $lastPage = max(1, (int) ceil($filteredTransferCount / $perPage));
        $currentPage = min(max(1, LengthAwarePaginator::resolveCurrentPage()), $lastPage);
        $pageItems = $groupedTransfers->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $payments = new LengthAwarePaginator(
            $pageItems,
            $filteredTransferCount,
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );

        $blocks = Resident::query()->distinct()->orderBy('block')->pluck('block');
        $availableMonths = IplPayment::query()
            ->distinct()
            ->orderByDesc('billing_month')
            ->pluck('billing_month');

        return view('payments.index', [
            'payments' => $payments,
            'filteredTotal' => $filteredTotal,
            'filteredCount' => $filteredCount,
            'filteredTransferCount' => $filteredTransferCount,
            'perPage' => $perPage,
            'blocks' => $blocks,
            'availableMonths' => $availableMonths,
            'filters' => $filters,
            'billing' => $this->billingService,
        ]);
    }

    public function print(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $allFilteredPayments = $query->get();
        $groupedTransfers = $this->billingService->groupPaymentsIntoTransfers($allFilteredPayments);

        $cashTransfers = $groupedTransfers->filter(
            fn (array $tx): bool => $this->billingService->isCashMethod((string) $tx['payment_method'])
        );
        $bankTransfers = $groupedTransfers->reject(
            fn (array $tx): bool => $this->billingService->isCashMethod((string) $tx['payment_method'])
        );

        $filterBadges = [];
        if ($filters['month'] !== '') {
            $filterBadges[] = 'Periode IPL: '.$this->billingService->formatMonthLong($filters['month']);
        }
        if ($filters['block'] !== '') {
            $filterBadges[] = 'Blok: '.$filters['block'];
        }
        if ($filters['method'] !== '') {
            $filterBadges[] = 'Metode: '.$filters['method'];
        }
        if ($filters['q'] !== '') {
            $filterBadges[] = 'Pencarian: "'.$filters['q'].'"';
        }

        return view('payments.print', [
            'transfers' => $groupedTransfers,
            'summary' => [
                'total_amount' => (int) $allFilteredPayments->sum('amount'),
                'transfer_count' => $groupedTransfers->count(),
                'months_count' => $allFilteredPayments->count(),
                'cash_total' => (int) $cashTransfers->sum('total_amount'),
                'cash_count' => $cashTransfers->count(),
                'bank_total' => (int) $bankTransfers->sum('total_amount'),
                'bank_count' => $bankTransfers->count(),
                'total_discount' => (int) $allFilteredPayments->sum('discount_amount'),
                'total_extra_fund' => (int) $allFilteredPayments->sum('extra_fund_amount'),
            ],
            'filters' => $filters,
            'filterBadges' => $filterBadges,
            'setting' => $this->billingService->getClusterSetting(),
            'billing' => $this->billingService,
        ]);
    }

    /**
     * @return array{0: Builder<IplPayment>, 1: array{month: string, block: string, method: string, q: string}}
     */
    private function buildFilteredQuery(Request $request): array
    {
        $selectedMonth = (string) $request->query('month', '');
        $selectedBlock = (string) $request->query('block', '');
        $selectedMethod = (string) $request->query('method', '');
        $search = trim((string) $request->query('q', ''));

        $query = IplPayment::query()
            ->with('resident')
            ->orderByDesc('paid_at')
            ->orderByDesc('id');

        if ($selectedMonth !== '') {
            $query->where('billing_month', $selectedMonth);
        }

        if ($selectedMethod !== '') {
            $query->where('payment_method', $selectedMethod);
        }

        if ($selectedBlock !== '') {
            $query->whereHas('resident', function ($residentQuery) use ($selectedBlock): void {
                $residentQuery->where('block', $selectedBlock);
            });
        }

        if ($search !== '') {
            $query->where(function ($outer) use ($search): void {
                $outer->whereHas('resident', function ($residentQuery) use ($search): void {
                    $residentQuery->where(function ($sub) use ($search): void {
                        $sub->whereLike('name', "%{$search}%", caseSensitive: false)
                            ->orWhereLike('unit_code', "%{$search}%", caseSensitive: false)
                            ->orWhereLike('payment_code', "%{$search}%", caseSensitive: false);
                    });
                })
                    ->orWhereLike('receipt_number', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('reference_code', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('notes', "%{$search}%", caseSensitive: false);
            });
        }

        return [
            $query,
            [
                'month' => $selectedMonth,
                'block' => $selectedBlock,
                'method' => $selectedMethod,
                'q' => $search,
            ],
        ];
    }

    public function store(StorePaymentRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $resident = Resident::query()->findOrFail($validated['resident_id']);

        $created = $this->billingService->recordPayment(
            resident: $resident,
            startMonth: $validated['billing_month'],
            monthsCount: (int) $validated['months_count'],
            amountPerMonth: (int) $validated['amount'],
            paidAt: $validated['paid_at'],
            paymentMethod: $validated['payment_method'],
            referenceCode: $validated['reference_code'] ?? null,
            notes: $validated['notes'] ?? null,
            discountTotal: (int) ($validated['discount_amount'] ?? 0),
            extraFundTotal: (int) ($validated['extra_fund_amount'] ?? 0),
        );

        $totalAmountInt = (int) $created->sum('amount');
        $totalPaid = $this->billingService->formatRupiah($totalAmountInt);
        $monthsCount = $created->count();
        $totalDiscount = (int) $created->sum('discount_amount');
        $totalExtra = (int) $created->sum('extra_fund_amount');
        $suffixParts = [];

        if ($totalDiscount > 0) {
            $suffixParts[] = 'hemat promo '.$this->billingService->formatRupiah($totalDiscount);
        }

        if ($totalExtra > 0) {
            $suffixParts[] = 'termasuk Dana Pengembangan '.$this->billingService->formatRupiah($totalExtra);
        }

        $suffix = count($suffixParts) > 0 ? ' ('.implode(', ', $suffixParts).')' : '';
        $message = "Pembayaran IPL {$resident->unit_code} ({$resident->name}) untuk {$monthsCount} bulan sebesar {$totalPaid}{$suffix} berhasil dicatat.";

        if ($request->expectsJson()) {
            $freshSummary = $this->billingService->getResidentBillingSummary($resident->fresh('payments'));

            return response()->json([
                'ok' => true,
                'message' => $message,
                'total_amount' => $totalAmountInt,
                'months_count' => $monthsCount,
                'resident' => [
                    'id' => $resident->id,
                    'unit_code' => $resident->unit_code,
                    'name' => $resident->name,
                    'next_payable_month' => $freshSummary['next_payable_month'],
                    'effective_last_paid_label' => $freshSummary['effective_last_paid_label'],
                    'unpaid_count' => $freshSummary['unpaid_count'],
                    'compact_arrears_badges' => $freshSummary['compact_arrears_badges'],
                ],
            ], 201);
        }

        return redirect()
            ->back()
            ->with('success', $message);
    }

    public function receipt(IplPayment $payment): View
    {
        $payment->load('resident');
        $siblings = $this->billingService->findTransferSiblings($payment);
        $transferGroup = $this->billingService->groupPaymentsIntoTransfers($siblings)->first();

        return view('payments.receipt', [
            'payment' => $payment,
            'group' => $transferGroup,
            'setting' => $this->billingService->getClusterSetting(),
            'billing' => $this->billingService,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$query] = $this->buildFilteredQuery($request);

        $groupedTransfers = $this->billingService->groupPaymentsIntoTransfers($query->get());
        $filename = 'riwayat-pembayaran-ipl-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($groupedTransfers): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'No. Kwitansi',
                'Kode Unit',
                'Blok',
                'Nama Warga',
                'Periode IPL',
                'Jumlah Bulan',
                'Tanggal Bayar',
                'Metode',
                'Nominal Transfer (Rp)',
                'Diskon (Rp)',
                'Dana Pengembangan (Rp)',
                'No. Referensi',
                'Catatan',
            ]);

            foreach ($groupedTransfers as $tx) {
                fputcsv($handle, [
                    $tx['receipt_number'],
                    $tx['resident']?->unit_code ?? '-',
                    $tx['resident']?->block ?? '-',
                    $tx['resident']?->name ?? '-',
                    $tx['period_label'],
                    $tx['months_count'],
                    $tx['paid_at']->format('Y-m-d'),
                    $tx['payment_method'],
                    $tx['total_amount'],
                    $tx['total_discount'],
                    $tx['total_extra_fund'],
                    $tx['reference_code'] ?? '',
                    $tx['notes'] ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function update(UpdatePaymentRequest $request, IplPayment $payment): RedirectResponse
    {
        $payment->load('resident');
        $validated = $request->validated();
        $unitCode = $payment->resident?->unit_code ?? '-';
        $applyGroup = $request->boolean('apply_group');

        $updated = $this->billingService->updatePaymentTransfer($payment, $validated, $applyGroup);
        $months = $updated->pluck('billing_month')->sort()->values()->all();
        $count = count($months);
        $periodSummary = $count > 1
            ? $this->billingService->formatMonthShort($months[0]).' – '.$this->billingService->formatMonthShort($months[$count - 1])." ({$count} bln)"
            : $this->billingService->formatMonthShort($months[0] ?? $payment->billing_month);

        return redirect()
            ->back()
            ->with('success', "Transaksi pembayaran {$unitCode} periode {$periodSummary} berhasil diperbarui.");
    }

    public function destroy(Request $request, IplPayment $payment): RedirectResponse|JsonResponse
    {
        $payment->load('resident');
        $resident = $payment->resident;
        $unitCode = $resident?->unit_code ?? '-';

        if ($request->boolean('apply_group')) {
            $siblings = $this->billingService->findTransferSiblings($payment);
            $count = $siblings->count();
            $deletedAmount = (int) $siblings->sum('amount');
            $removedMonths = $siblings->pluck('billing_month')->values()->all();
            $periodLabel = $this->billingService->groupPaymentsIntoTransfers($siblings)->first()['period_label']
                ?? $this->billingService->formatMonthShort($payment->billing_month);

            DB::transaction(function () use ($siblings, $resident, $removedMonths): void {
                foreach ($siblings as $row) {
                    $row->delete();
                }

                if ($resident !== null) {
                    $this->billingService->recalculateLastPaidMonthAfterRemoval($resident, $removedMonths);
                }
            });

            $message = "Transaksi pembayaran {$unitCode} ({$periodLabel}, {$count} bln) telah dihapus.";

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => $message,
                    'deleted_count' => 1,
                    'deleted_months_count' => $count,
                    'deleted_amount' => $deletedAmount,
                ]);
            }

            return redirect()
                ->back()
                ->with('success', $message);
        }

        $monthLabel = $this->billingService->formatMonthShort($payment->billing_month);
        $deletedAmount = (int) $payment->amount;

        $payment->delete();
        $this->billingService->handleDeletedPayment($payment);

        $message = "Catatan pembayaran {$unitCode} periode {$monthLabel} telah dihapus.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'deleted_count' => 1,
                'deleted_months_count' => 1,
                'deleted_amount' => $deletedAmount,
            ]);
        }

        return redirect()
            ->back()
            ->with('success', $message);
    }

    public function bulkDestroy(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct'],
        ], [
            'ids.required' => 'Pilih minimal satu transaksi pembayaran yang ingin dihapus.',
        ]);

        $primaryPayments = IplPayment::query()
            ->with('resident')
            ->whereIn('id', $validated['ids'])
            ->get();

        if ($primaryPayments->isEmpty()) {
            $errorMsg = 'Transaksi yang dipilih sudah tidak ditemukan.';

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $errorMsg], 404);
            }

            return redirect()->back()->with('error', $errorMsg);
        }

        $deletedTransferCount = 0;
        $deletedMonthsCount = 0;
        $deletedAmount = 0;
        $processedIds = [];

        DB::transaction(function () use ($primaryPayments, &$deletedTransferCount, &$deletedMonthsCount, &$deletedAmount, &$processedIds): void {
            /** @var array<int, array{resident: Resident, months: list<string>}> $removedByResident */
            $removedByResident = [];

            foreach ($primaryPayments as $primary) {
                if (isset($processedIds[$primary->id])) {
                    continue;
                }

                $siblings = $this->billingService->findTransferSiblings($primary);
                $deletedTransferCount++;

                foreach ($siblings as $row) {
                    if (isset($processedIds[$row->id])) {
                        continue;
                    }
                    $processedIds[$row->id] = true;
                    $deletedMonthsCount++;
                    $deletedAmount += (int) $row->amount;

                    if ($primary->resident !== null) {
                        $rid = $primary->resident->id;
                        $removedByResident[$rid] ??= ['resident' => $primary->resident, 'months' => []];
                        $removedByResident[$rid]['months'][] = $row->billing_month;
                    }

                    $row->delete();
                }
            }

            foreach ($removedByResident as $entry) {
                $this->billingService->recalculateLastPaidMonthAfterRemoval($entry['resident'], $entry['months']);
            }
        });

        $amountFormatted = $this->billingService->formatRupiah($deletedAmount);
        $message = "{$deletedTransferCount} transaksi pembayaran ({$deletedMonthsCount} bln, total {$amountFormatted}) berhasil dihapus.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'deleted_count' => $deletedTransferCount,
                'deleted_months_count' => $deletedMonthsCount,
                'deleted_amount' => $deletedAmount,
            ]);
        }

        return redirect()
            ->back()
            ->with('success', $message);
    }
}
