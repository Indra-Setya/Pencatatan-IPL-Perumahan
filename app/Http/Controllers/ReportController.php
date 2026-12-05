<?php

namespace App\Http\Controllers;

use App\Services\IplBillingService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly IplBillingService $billingService,
    ) {}

    public function index(Request $request): View
    {
        $year = (int) $request->query('year', now()->year);
        $range = (string) $request->query('range', '6m');

        if (! in_array($range, ['6m', 'year'], true)) {
            $range = '6m';
        }

        $currentYear = now()->year;
        $years = [$currentYear, $currentYear - 1];

        return view('reports.index', [
            'report' => $this->billingService->getReportData($year, $range),
            'years' => $years,
            'billing' => $this->billingService,
        ]);
    }

    public function official(Request $request): View
    {
        $month = (string) $request->query('month', $this->billingService->currentMonth());

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = $this->billingService->currentMonth();
        }

        return view('reports.official', [
            'official' => $this->billingService->getOfficialMonthlyReport($month),
            'billing' => $this->billingService,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $year = (int) $request->query('year', now()->year);
        $range = (string) $request->query('range', 'year');
        $report = $this->billingService->getReportData($year, $range);
        $filename = "laporan-kas-ipl-{$year}-{$range}.csv";

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Bulan', 'Pemasukan IPL (Rp)', 'Pengeluaran Kas (Rp)', 'Surplus / Defisit (Rp)', 'Saldo Kas Akhir (Rp)']);

            foreach ($report['monthly_series']['rows'] as $row) {
                fputcsv($handle, [
                    $row['label'],
                    $row['income'],
                    $row['expense'],
                    $row['surplus'],
                    $row['balance'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
