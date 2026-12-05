<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateClusterSettingRequest;
use App\Services\IplBillingService;
use Illuminate\Http\RedirectResponse;

class ClusterSettingController extends Controller
{
    public function __construct(
        private readonly IplBillingService $billingService,
    ) {}

    public function update(UpdateClusterSettingRequest $request): RedirectResponse
    {
        $setting = $this->billingService->getClusterSetting();
        $data = $request->validated();
        $data['public_transparency_enabled'] = $request->boolean('public_transparency_enabled');
        $setting->update($data);

        $totalOpening = $this->billingService->formatRupiah($setting->totalOpeningBalance());

        return redirect()
            ->back()
            ->with('success', "Pengaturan {$setting->cluster_name} & saldo awal kas ({$totalOpening}) berhasil diperbarui.");
    }
}
