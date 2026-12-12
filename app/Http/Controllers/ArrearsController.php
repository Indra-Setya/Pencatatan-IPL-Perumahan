<?php

namespace App\Http\Controllers;

use App\Models\Resident;
use App\Services\IplBillingService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
                $haystack = mb_strtolower(
                    $summary['resident']->name.' '
                    .$summary['resident']->unit_code.' '
                    .($summary['resident']->payment_code ?? '').' '
                    .$summary['resident']->block.' '
                    .($summary['resident']->phone ?? '')
                );

                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })
            ->sortByDesc('total_arrears')
            ->values();

        $totalFilteredCount = $filtered->count();
        $requestedPerPage = (int) $request->query('per_page', 25);
        $perPage = in_array($requestedPerPage, [25, 50, 100], true) ? $requestedPerPage : 25;
        $lastPage = max(1, (int) ceil($totalFilteredCount / $perPage));
        $currentPage = min(max(1, LengthAwarePaginator::resolveCurrentPage()), $lastPage);
        $pageItems = $filtered->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $paginatedItems = new LengthAwarePaginator(
            $pageItems,
            $totalFilteredCount,
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );

        $blocks = Resident::query()->distinct()->orderBy('block')->pluck('block');

        return view('arrears.index', [
            'items' => $paginatedItems,
            'totalFilteredCount' => $totalFilteredCount,
            'perPage' => $perPage,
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
            'setting' => $this->billingService->getClusterSetting(),
            'billing' => $this->billingService,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $selectedBlock = (string) $request->query('block', '');
        $selectedSeverity = (string) $request->query('severity', 'all');
        $search = trim((string) $request->query('q', ''));

        $allSummaries = $this->billingService->getAllResidentsSummaries(onlyActive: true);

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
                $haystack = mb_strtolower(
                    $summary['resident']->name.' '
                    .$summary['resident']->unit_code.' '
                    .($summary['resident']->payment_code ?? '').' '
                    .$summary['resident']->block.' '
                    .($summary['resident']->phone ?? '')
                );

                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })
            ->sortByDesc('total_arrears')
            ->values();

        $filename = 'daftar-tunggakan-ipl-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($filtered): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Kode Unit',
                'Blok',
                'Nama Warga',
                'No. HP',
                'Tarif IPL / Bln (Rp)',
                'Terakhir Bayar',
                'Periode Belum Lunas',
                'Jumlah Bulan',
                'Total Tunggakan (Rp)',
            ]);

            foreach ($filtered as $item) {
                fputcsv($handle, [
                    $item['resident']->unit_code,
                    $item['resident']->block,
                    $item['resident']->name,
                    $item['resident']->phone ?? '',
                    $item['resident']->monthly_fee,
                    $item['effective_last_paid_label'],
                    implode(', ', $item['compact_arrears_badges']),
                    $item['unpaid_count'],
                    $item['total_arrears'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
