<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInternalTransferRequest;
use App\Models\InternalTransfer;
use App\Services\IplBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InternalTransferController extends Controller
{
    public function __construct(
        private readonly IplBillingService $billingService,
    ) {}

    public function store(StoreInternalTransferRequest $request): RedirectResponse|JsonResponse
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
        $message = "Mutasi internal {$transfer->directionLabel()} sebesar {$amountFormatted} ({$transfer->reference_number}) berhasil dicatat. Saldo Kas & Bank otomatis disesuaikan.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'transfer' => [
                    'id' => $transfer->id,
                    'reference_number' => $transfer->reference_number,
                    'amount' => (int) $transfer->amount,
                ],
            ], 201);
        }

        return redirect()
            ->back()
            ->with('success', $message);
    }

    public function destroy(Request $request, InternalTransfer $internalTransfer): RedirectResponse|JsonResponse
    {
        $ref = $internalTransfer->reference_number;
        $label = $internalTransfer->directionLabel();
        $internalTransfer->delete();

        $message = "Mutasi internal {$label} ({$ref}) berhasil dihapus.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'deleted_count' => 1,
            ]);
        }

        return redirect()
            ->back()
            ->with('success', $message);
    }
}
