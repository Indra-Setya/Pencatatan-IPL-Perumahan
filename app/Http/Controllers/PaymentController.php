<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\UpdatePaymentRequest;
use App\Models\IplPayment;
use App\Models\Resident;
use App\Services\IplBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
                                ->orWhereLike('unit_code', "%{$search}%", caseSensitive: false);
                        });
                    }
                });

                if ($search !== '' && $selectedBlock === '') {
                    $outer->orWhereLike('receipt_number', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('reference_code', "%{$search}%", caseSensitive: false);
                }
            });
        }

        $filteredTotal = (int) (clone $query)->sum('amount');
        $filteredCount = (clone $query)->count();
        $payments = $query->paginate(15)->withQueryString();

        $blocks = Resident::query()->distinct()->orderBy('block')->pluck('block');
        $availableMonths = IplPayment::query()
            ->distinct()
            ->orderByDesc('billing_month')
            ->pluck('billing_month');

        return view('payments.index', [
            'payments' => $payments,
            'filteredTotal' => $filteredTotal,
            'filteredCount' => $filteredCount,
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

    public function store(StorePaymentRequest $request): RedirectResponse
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
        );

        $totalPaid = $this->billingService->formatRupiah((int) $created->sum('amount'));
        $monthsCount = $created->count();

        return redirect()
            ->back()
            ->with('success', "Pembayaran IPL {$resident->unit_code} ({$resident->name}) untuk {$monthsCount} bulan sebesar {$totalPaid} berhasil dicatat.");
    }

    public function receipt(IplPayment $payment): View
    {
        $payment->load('resident');

        return view('payments.receipt', [
            'payment' => $payment,
            'setting' => $this->billingService->getClusterSetting(),
            'billing' => $this->billingService,
        ]);
    }

    public function update(UpdatePaymentRequest $request, IplPayment $payment): RedirectResponse
    {
        $payment->load('resident');
        $payment->update($request->validated());
        $unitCode = $payment->resident?->unit_code ?? '-';
        $monthLabel = $this->billingService->formatMonthShort($payment->billing_month);

        return redirect()
            ->back()
            ->with('success', "Catatan pembayaran {$unitCode} periode {$monthLabel} berhasil diperbarui.");
    }

    public function destroy(IplPayment $payment): RedirectResponse
    {
        $payment->load('resident');
        $unitCode = $payment->resident?->unit_code ?? '-';
        $monthLabel = $this->billingService->formatMonthShort($payment->billing_month);

        $payment->delete();
        $this->billingService->handleDeletedPayment($payment);

        return redirect()
            ->back()
            ->with('success', "Catatan pembayaran {$unitCode} periode {$monthLabel} telah dihapus.");
    }
}
