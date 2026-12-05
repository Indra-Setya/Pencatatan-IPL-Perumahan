<?php

namespace App\Http\Controllers;

use App\Models\Resident;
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

    public function matrix(Request $request): View
    {
        $year = (int) $request->query('year', now()->year);
        $block = (string) $request->query('block', '');
        $currentYear = now()->year;
        $years = [$currentYear, $currentYear - 1, $currentYear - 2];
        $blocks = Resident::query()->where('is_active', true)->distinct()->orderBy('block')->pluck('block');

        return view('reports.matrix', [
            'matrix' => $this->billingService->getAnnualPaymentMatrix($year, $block),
            'setting' => $this->billingService->getClusterSetting(),
            'years' => $years,
            'blocks' => $blocks,
            'billing' => $this->billingService,
        ]);
    }

    public function exportMatrixCsv(Request $request): StreamedResponse
    {
        $year = (int) $request->query('year', now()->year);
        $block = (string) $request->query('block', '');
        $matrix = $this->billingService->getAnnualPaymentMatrix($year, $block);
        $filename = "matriks-ipl-{$year}.csv";

        return response()->streamDownload(function () use ($matrix): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            $header = ['Kode Unit', 'Blok', 'Nama Warga', 'Tarif / Bln'];

            foreach ($matrix['months'] as $m) {
                $header[] = $m['short'].' '.$matrix['year'];
            }

            $header[] = 'Lunas (Bln)';
            $header[] = 'Belum Bayar (Bln)';
            fputcsv($handle, $header);

            foreach ($matrix['rows'] as $row) {
                $line = [
                    $row['resident']->unit_code,
                    $row['resident']->block,
                    $row['resident']->name,
                    $row['resident']->monthly_fee,
                ];

                foreach ($matrix['months'] as $m) {
                    $status = $row['cells'][$m['ym']]['status'];
                    $line[] = match ($status) {
                        'lunas', 'lunas_awal' => 'LUNAS',
                        'belum_bayar' => 'BELUM',
                        'belum_mulai' => '-',
                        default => '',
                    };
                }

                $line[] = $row['paid_count'];
                $line[] = $row['unpaid_count'];
                fputcsv($handle, $line);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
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
