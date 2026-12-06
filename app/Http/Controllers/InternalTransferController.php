<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInternalTransferRequest;
use App\Models\InternalTransfer;
use App\Services\IplBillingService;
use Illuminate\Http\RedirectResponse;

class InternalTransferController extends Controller
{
    public function __construct(
        private readonly IplBillingService $billingService,
    ) {}

    public function store(StoreInternalTransferRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $transfer = InternalTransfer::query()->create([
            'reference_number' => $this->billingService->generateInternalTransferReference($validated['transferred_at']),
            'direction' => $validated['direction'],
            'amount' => (int) $validated['amount'],
            'transferred_at' => $validated['transferred_at'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $amountFormatted = $this->billingService->formatRupiah($transfer->amount);

        return redirect()
            ->back()
            ->with('success', "Mutasi internal {$transfer->directionLabel()} sebesar {$amountFormatted} ({$transfer->reference_number}) berhasil dicatat. Saldo Kas & Bank otomatis disesuaikan.");
    }

    public function destroy(InternalTransfer $internalTransfer): RedirectResponse
    {
        $ref = $internalTransfer->reference_number;
        $label = $internalTransfer->directionLabel();
        $internalTransfer->delete();

        return redirect()
            ->back()
            ->with('success', "Mutasi internal {$label} ({$ref}) berhasil dihapus.");
    }
}
