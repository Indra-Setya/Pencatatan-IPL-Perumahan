<?php

namespace App\Http\Controllers;

use App\Services\IplBillingService;
use App\Services\PdfPaymentImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class PdfImportController extends Controller
{
    public function __construct(
        private readonly PdfPaymentImportService $pdfImportService,
        private readonly IplBillingService $billingService,
    ) {}

    public function preview(Request $request): View|RedirectResponse
    {
        $request->validate([
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ], [
            'pdf_file.required' => 'Pilih file PDF laporan pemasukan IPL terlebih dahulu.',
            'pdf_file.mimes' => 'File harus berformat PDF (.pdf).',
            'pdf_file.max' => 'Ukuran file PDF maksimal 5 MB.',
        ]);

        $file = $request->file('pdf_file');

        if ($file === null) {
            return redirect()->route('payments.index')->with('error', 'File PDF tidak dapat dibaca.');
        }

        $binary = file_get_contents($file->getRealPath());

        if ($binary === false || $binary === '') {
            return redirect()->route('payments.index')->with('error', 'Isi file PDF kosong.');
        }

        try {
            $parsed = $this->pdfImportService->parseContent($binary, $file->getClientOriginalName());
        } catch (Throwable) {
            return redirect()
                ->route('payments.index')
                ->with('error', 'File PDF tidak dapat dibaca. Pastikan PDF berisi teks tabel (ekspor dari Excel/Docs), bukan hasil foto scan gambar.');
        }

        if (count($parsed['rows']) === 0) {
            return redirect()
                ->route('payments.index')
                ->with('error', 'Tidak ditemukan baris transaksi pembayaran pada PDF tersebut. Pastikan format tabel memiliki kolom Tanggal, Item Pemasukan, dan Nominal.');
        }

        return view('payments.import-pdf-preview', [
            'parsed' => $parsed,
            'billing' => $this->billingService,
        ]);
    }

    public function commit(Request $request): RedirectResponse
    {
        $rows = [];
        $rowsJson = $request->input('rows_json');

        if (is_string($rowsJson) && trim($rowsJson) !== '') {
            $decoded = json_decode($rowsJson, true);

            if (is_array($decoded)) {
                $rows = $decoded;
            }
        } elseif (is_array($request->input('rows'))) {
            $rows = array_values(array_filter(
                $request->input('rows'),
                fn (mixed $row): bool => is_array($row) && ! empty($row['selected']),
            ));
        }

        if (count($rows) === 0) {
            return redirect()
                ->route('payments.index')
                ->with('error', 'Tidak ada baris pembayaran yang dipilih untuk diimpor.');
        }

        $result = $this->pdfImportService->commitRows($rows);
        $amountFormatted = $this->billingService->formatRupiah($result['imported_amount']);

        $message = "Impor PDF berhasil: {$result['imported_rows']} transaksi ({$result['imported_months']} bulan IPL) senilai {$amountFormatted} tercatat";

        if ($result['created_residents'] > 0) {
            $message .= ", {$result['created_residents']} unit warga baru otomatis dibuat";
        }

        if ($result['skipped_duplicates'] > 0) {
            $message .= ", {$result['skipped_duplicates']} bulan duplikat dilewati";
        }

        return redirect()
            ->route('payments.index')
            ->with('success', $message.'.');
    }
}
