<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\UpdatePaymentRequest;
use App\Models\IplPayment;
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
        $selectedYear = (string) $request->query('year', '');
        $selectedMethod = (string) $request->query('method', '');
        $search = trim((string) $request->query('q', ''));

        $query = IplPayment::query()
            ->orderByDesc('billing_month')
            ->orderByDesc('id');

        if ($selectedYear !== '' && preg_match('/^\d{4}$/', $selectedYear) === 1) {
            $query->where('billing_month', 'like', "{$selectedYear}-%");
        }

        if ($selectedMethod !== '') {
            $query->where('payment_method', $selectedMethod);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search): void {
                $sub->whereLike('receipt_number', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('reference_code', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('notes', "%{$search}%", caseSensitive: false);
            });
        }

        $filteredTotal = (int) (clone $query)->sum('amount');
        $filteredCount = (clone $query)->count();
        $payments = $query->paginate(15)->withQueryString();

        $availableYears = IplPayment::query()
            ->pluck('billing_month')
            ->map(fn (string $ym): string => substr($ym, 0, 4))
            ->unique()
            ->sortDesc()
            ->values();

        return view('payments.index', [
            'payments' => $payments,
            'filteredTotal' => $filteredTotal,
            'filteredCount' => $filteredCount,
            'availableYears' => $availableYears,
            'billingStatus' => $this->billingService->getPersonalBillingStatus(),
            'filters' => [
                'year' => $selectedYear,
                'method' => $selectedMethod,
                'q' => $search,
            ],
            'billing' => $this->billingService,
        ]);
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $created = $this->billingService->recordPayment(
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
        $firstLabel = $this->billingService->formatMonthShort($created->first()->billing_month);

        return redirect()
            ->back()
            ->with('success', "Pembayaran IPL Anda untuk {$monthsCount} bulan (mulai {$firstLabel}) sebesar {$totalPaid} berhasil dicatat.");
    }

    public function update(UpdatePaymentRequest $request, IplPayment $payment): RedirectResponse
    {
        $payment->update($request->validated());
        $monthLabel = $this->billingService->formatMonthLong($payment->billing_month);

        return redirect()
            ->back()
            ->with('success', "Catatan pembayaran IPL periode {$monthLabel} berhasil diperbarui.");
    }

    public function destroy(IplPayment $payment): RedirectResponse
    {
        $monthLabel = $this->billingService->formatMonthLong($payment->billing_month);

        $payment->delete();
        $this->billingService->handleDeletedPayment($payment);

        return redirect()
            ->back()
            ->with('success', "Catatan pembayaran IPL periode {$monthLabel} telah dihapus.");
    }
}
