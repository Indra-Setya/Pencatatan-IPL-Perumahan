<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateClusterSettingRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\InternalTransfer;
use App\Models\IplPayment;
use App\Models\Resident;
use App\Services\IplBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        foreach (['admin_title' => 'Admin IPL', 'chairman_rt1_title' => 'Ketua RT 001', 'chairman_rt2_title' => 'Ketua RT 002'] as $field => $fallback) {
            if (array_key_exists($field, $data) && trim((string) $data[$field]) === '') {
                $data[$field] = $fallback;
            }
        }

        if (isset($data['default_monthly_fee']) && (int) $data['default_monthly_fee'] < 10000) {
            $data['default_monthly_fee'] = 200000;
        }

        $setting->update($data);

        $totalOpening = $this->billingService->formatRupiah($setting->totalOpeningBalance());

        return redirect()
            ->back()
            ->with('success', "Pengaturan {$setting->cluster_name} & saldo awal kas ({$totalOpening}) berhasil diperbarui.");
    }

    public function regeneratePublicToken(): RedirectResponse
    {
        $setting = $this->billingService->getClusterSetting();
        $setting->update([
            'public_token' => Str::lower(Str::random(16)),
        ]);

        return redirect()
            ->back()
            ->with('success', 'Link halaman transparansi warga berhasil diacak ulang. Link lama otomatis tidak berlaku lagi.');
    }

    public function downloadBackup(): StreamedResponse
    {
        $setting = $this->billingService->getClusterSetting();
        $slug = Str::slug($setting->cluster_name ?: 'lokaipl');
        $filename = "backup-{$slug}-".now()->format('Ymd-His').'.json';

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'app' => 'LokaIPL',
            'cluster_setting' => $setting->toArray(),
            'expense_categories' => ExpenseCategory::query()->orderBy('id')->get()->toArray(),
            'residents' => Resident::query()->orderBy('block')->orderBy('unit_code')->get()->toArray(),
            'ipl_payments' => IplPayment::query()->orderBy('paid_at')->orderBy('id')->get()->toArray(),
            'expenses' => Expense::query()->orderBy('spent_at')->orderBy('id')->get()->toArray(),
            'internal_transfers' => InternalTransfer::query()->orderBy('transferred_at')->orderBy('id')->get()->toArray(),
        ];

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }
}
