<?php

namespace App\Http\Controllers;

use App\Models\Resident;
use App\Services\IplBillingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArrearsController extends Controller
{
    public function __construct(
        private readonly IplBillingService $billingService,
    ) {}

    public function index(Request $request): View
    {
        $selectedBlock = (string) $request->query('block', '');
        $selectedSeverity = (string) $request->query('severity', 'all');
        $search = trim((string) $request->query('q', ''));

        $allSummaries = $this->billingService->getAllResidentsSummaries(onlyActive: true);

        $totalArrearsAll = (int) $allSummaries->sum('total_arrears');
        $totalUnpaidMonthsAll = (int) $allSummaries->sum('unpaid_count');
        $unitsWithArrearsCount = $allSummaries->filter(fn (array $s): bool => $s['unpaid_count'] > 0)->count();
        $paidUpUnitsCount = $allSummaries->filter(fn (array $s): bool => $s['unpaid_count'] === 0)->count();
        $criticalUnitsCount = $allSummaries->filter(fn (array $s): bool => $s['unpaid_count'] >= 2)->count();

        $filtered = $allSummaries->filter(function (array $summary) use ($selectedBlock, $selectedSeverity, $search): bool {
            if ($summary['unpaid_count'] === 0 && $selectedSeverity !== 'lunas') {
                return false;
            }

            if ($selectedSeverity === 'critical' && $summary['unpaid_count'] < 2) {
                return false;
            }

            if ($selectedSeverity === 'current_only' && ! ($summary['unpaid_count'] === 1 && $summary['overdue_past_count'] === 0)) {
                return false;
            }

            if ($selectedSeverity === 'lunas' && $summary['unpaid_count'] > 0) {
                return false;
            }

            if ($selectedBlock !== '' && $summary['resident']->block !== $selectedBlock) {
                return false;
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower($summary['resident']->name.' '.$summary['resident']->unit_code.' '.$summary['resident']->block);

                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })
            ->sortByDesc('total_arrears')
            ->values();

        $blocks = Resident::query()->distinct()->orderBy('block')->pluck('block');

        return view('arrears.index', [
            'items' => $filtered,
            'stats' => [
                'total_arrears' => $totalArrearsAll,
                'total_unpaid_months' => $totalUnpaidMonthsAll,
                'units_with_arrears' => $unitsWithArrearsCount,
                'paid_up_units' => $paidUpUnitsCount,
                'critical_units' => $criticalUnitsCount,
                'total_active_units' => $allSummaries->count(),
            ],
            'blocks' => $blocks,
            'filters' => [
                'block' => $selectedBlock,
                'severity' => $selectedSeverity,
                'q' => $search,
            ],
            'billing' => $this->billingService,
        ]);
    }
}
