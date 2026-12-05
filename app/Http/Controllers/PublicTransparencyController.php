<?php

namespace App\Http\Controllers;

use App\Models\Resident;
use App\Services\IplBillingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicTransparencyController extends Controller
{
    public function __construct(
        private readonly IplBillingService $billingService,
    ) {}

    public function show(Request $request, string $token): View
    {
        $setting = $this->billingService->getClusterSetting();

        if (! $setting->public_transparency_enabled || $setting->public_token !== $token) {
            abort(404);
        }

        $month = (string) $request->query('month', $this->billingService->currentMonth());

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = $this->billingService->currentMonth();
        }

        $selectedBlock = (string) $request->query('block', '');
        $official = $this->billingService->getOfficialMonthlyReport($month);
        $summaries = $this->billingService->getAllResidentsSummaries(onlyActive: true);

        $filteredUnits = $summaries
            ->filter(fn (array $s): bool => $selectedBlock === '' || $s['resident']->block === $selectedBlock)
            ->values();

        $paidCount = $summaries->filter(fn (array $s): bool => $s['is_current_month_paid'])->count();
        $totalUnits = $summaries->count();
        $complianceRate = $totalUnits > 0 ? (int) round(($paidCount / $totalUnits) * 100) : 0;
        $blocks = Resident::query()->where('is_active', true)->distinct()->orderBy('block')->pluck('block');

        return view('public.transparency', [
            'setting' => $setting,
            'official' => $official,
            'units' => $filteredUnits,
            'blocks' => $blocks,
            'selectedBlock' => $selectedBlock,
            'paidCount' => $paidCount,
            'totalUnits' => $totalUnits,
            'complianceRate' => $complianceRate,
            'billing' => $this->billingService,
        ]);
    }
}
