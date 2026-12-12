<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\UpdatePaymentRequest;
use App\Models\IplPayment;
use App\Models\Resident;
use App\Services\IplBillingService;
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

        if ($selectedBlock !== '' || $search !== '') {
            $query->where(function ($outer) use ($selectedBlock, $search): void {
                $outer->whereHas('resident', function ($residentQuery) use ($selectedBlock, $search): void {
                    if ($selectedBlock !== '') {
                        $residentQuery->where('block', $selectedBlock);
                    }

                    if ($search !== '') {
                        $residentQuery->where(function ($sub) use ($search): void {
                            $sub->whereLike('name', "%{$search}%", caseSensitive: false)
                                ->orWhereLike('unit_code', "%{$search}%", caseSensitive: false)
                                ->orWhereLike('payment_code', "%{$search}%", caseSensitive: false);
                        });
                    }
                });

                if ($search !== '' && $selectedBlock === '') {
                    $outer->orWhereLike('receipt_number', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('reference_code', "%{$search}%", caseSensitive: false);
                }
            });
        }

        $allFilteredPayments = $query->get();
        $filteredTotal = (int) $allFilteredPayments->sum('amount');
        $filteredCount = $allFilteredPayments->count();

        $groupedTransfers = $this->billingService->groupPaymentsIntoTransfers($allFilteredPayments);
        $filteredTransferCount = $groupedTransfers->count();

        $perPage = 15;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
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
            'blocks' => $blocks,
            'availableMonths' => $availableMonths,
            'filters' => [
                'month' => $selectedMonth,
                'block' => $selectedBlock,
                'method' => $selectedMethod,
                'q' => $search,
            ],
            'billing' => $this->billingService,
        ]);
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

        if ($selectedBlock !== '' || $search !== '') {
            $query->where(function ($outer) use ($selectedBlock, $search): void {
                $outer->whereHas('resident', function ($residentQuery) use ($selectedBlock, $search): void {
                    if ($selectedBlock !== '') {
                        $residentQuery->where('block', $selectedBlock);
                    }

                    if ($search !== '') {
                        $residentQuery->where(function ($sub) use ($search): void {
                            $sub->whereLike('name', "%{$search}%", caseSensitive: false)
                                ->orWhereLike('unit_code', "%{$search}%", caseSensitive: false)
                                ->orWhereLike('payment_code', "%{$search}%", caseSensitive: false);
                        });
                    }
                });

                if ($search !== '' && $selectedBlock === '') {
                    $outer->orWhereLike('receipt_number', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('reference_code', "%{$search}%", caseSensitive: false);
                }
            });
        }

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

        if ($request->boolean('apply_group')) {
            $siblings = $this->billingService->findTransferSiblings($payment);
            $count = max(1, $siblings->count());
            $totalAmount = (int) $validated['amount'];
            $base = intdiv($totalAmount, $count);
            $rem = $totalAmount - ($base * $count);

            DB::transaction(function () use ($siblings, $validated, $base, $rem): void {
                foreach ($siblings->values() as $idx => $row) {
                    $row->update([
                        'amount' => $base + ($idx === 0 ? $rem : 0),
                        'paid_at' => $validated['paid_at'],
                        'payment_method' => $validated['payment_method'],
                        'reference_code' => $validated['reference_code'] ?? null,
                        'notes' => $validated['notes'] ?? null,
                    ]);
                }
            });

            $label = $count > 1 ? "{$count} bulan" : $this->billingService->formatMonthShort($payment->billing_month);

            return redirect()
                ->back()
                ->with('success', "Transaksi pembayaran {$unitCode} ({$label}) berhasil diperbarui.");
        }

        $payment->update($validated);
        $monthLabel = $this->billingService->formatMonthShort($payment->billing_month);

        return redirect()
            ->back()
            ->with('success', "Catatan pembayaran {$unitCode} periode {$monthLabel} berhasil diperbarui.");
    }

    public function destroy(Request $request, IplPayment $payment): RedirectResponse
    {
        $payment->load('resident');
        $resident = $payment->resident;
        $unitCode = $resident?->unit_code ?? '-';

        if ($request->boolean('apply_group')) {
            $siblings = $this->billingService->findTransferSiblings($payment);
            $count = $siblings->count();
            $periodLabel = $this->billingService->groupPaymentsIntoTransfers($siblings)->first()['period_label']
                ?? $this->billingService->formatMonthShort($payment->billing_month);

            DB::transaction(function () use ($siblings, $resident): void {
                foreach ($siblings as $row) {
                    $row->delete();
                }

                if ($resident !== null) {
                    $resident->update(['last_paid_month' => null]);
                    $this->billingService->advanceLastPaidMonthContiguously($resident);
                }
            });

            return redirect()
                ->back()
                ->with('success', "Transaksi pembayaran {$unitCode} ({$periodLabel}, {$count} bln) telah dihapus.");
        }

        $monthLabel = $this->billingService->formatMonthShort($payment->billing_month);

        $payment->delete();
        $this->billingService->handleDeletedPayment($payment);

        return redirect()
            ->back()
            ->with('success', "Catatan pembayaran {$unitCode} periode {$monthLabel} telah dihapus.");
    }
}
