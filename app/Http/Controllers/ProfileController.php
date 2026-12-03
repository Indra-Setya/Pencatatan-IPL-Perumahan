<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Services\IplBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(
        private readonly IplBillingService $billingService,
    ) {}

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $profile = $this->billingService->getProfile();
        $profile->update($request->validated());

        return redirect()
            ->back()
            ->with('success', 'Pengaturan rumah & status pembayaran terakhir IPL berhasil disimpan.');
    }

    public function setLastPaid(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'last_paid_month' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        $profile = $this->billingService->getProfile();
        $month = $validated['last_paid_month'] ?: null;
        $profile->update(['last_paid_month' => $month]);

        $label = $month !== null
            ? $this->billingService->formatMonthLong($month)
            : 'Belum pernah bayar';

        return redirect()
            ->back()
            ->with('success', "Status pembayaran terakhir IPL diatur sampai dengan: {$label}. Tunggakan bulan berikutnya otomatis terpantau.");
    }
}
