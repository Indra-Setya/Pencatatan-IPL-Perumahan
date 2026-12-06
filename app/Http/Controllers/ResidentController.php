<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreResidentRequest;
use App\Http\Requests\UpdateResidentRequest;
use App\Models\Resident;
use App\Services\IplBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResidentController extends Controller
{
    public function __construct(
        private readonly IplBillingService $billingService,
    ) {}

    public function index(Request $request): View
    {
        $selectedBlock = (string) $request->query('block', '');
        $search = trim((string) $request->query('q', ''));

        $summaries = $this->billingService->getAllResidentsSummaries(onlyActive: false);

        $filtered = $summaries->filter(function (array $summary) use ($selectedBlock, $search): bool {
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
        })->values();

        $blocks = Resident::query()->distinct()->orderBy('block')->pluck('block');

        return view('residents.index', [
            'summaries' => $filtered,
            'blocks' => $blocks,
            'previousMonth' => $this->billingService->previousMonth(),
            'previousMonthLabel' => $this->billingService->formatMonthLong($this->billingService->previousMonth()),
            'currentMonth' => $this->billingService->currentMonth(),
            'currentMonthLabel' => $this->billingService->formatMonthLong($this->billingService->currentMonth()),
            'filters' => [
                'block' => $selectedBlock,
                'q' => $search,
            ],
            'billing' => $this->billingService,
        ]);
    }

    public function store(StoreResidentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        $resident = Resident::query()->create($data);

        return redirect()
            ->route('residents.index')
            ->with('success', "Data warga {$resident->unit_code} ({$resident->name}) berhasil ditambahkan.");
    }

    public function update(UpdateResidentRequest $request, Resident $resident): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $resident->update($data);

        return redirect()
            ->route('residents.index')
            ->with('success', "Data warga {$resident->unit_code} ({$resident->name}) berhasil diperbarui.");
    }

    public function updateLastPaid(Request $request, Resident $resident): RedirectResponse
    {
        $validated = $request->validate([
            'last_paid_month' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        $month = $validated['last_paid_month'] ?: null;
        $resident->update(['last_paid_month' => $month]);

        $label = $month !== null ? $this->billingService->formatMonthLong($month) : 'Belum pernah bayar';

        return redirect()
            ->back()
            ->with('success', "Status pembayaran terakhir {$resident->unit_code} ({$resident->name}) diatur ke: {$label}.");
    }

    public function bulkSetLastPaid(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'resident_ids' => ['nullable', 'array'],
            'resident_ids.*' => ['integer', 'exists:residents,id'],
            'scope' => ['required', 'string', 'in:selected,all_active'],
        ]);

        $targetMonth = $validated['target_month'];

        if ($validated['scope'] === 'all_active') {
            $updatedCount = Resident::query()
                ->where('is_active', true)
                ->update(['last_paid_month' => $targetMonth]);
        } else {
            $ids = $validated['resident_ids'] ?? [];

            if (count($ids) === 0) {
                return redirect()
                    ->back()
                    ->with('error', 'Pilih minimal satu warga terlebih dahulu atau gunakan opsi semua warga aktif.');
            }

            $updatedCount = Resident::query()
                ->whereIn('id', $ids)
                ->update(['last_paid_month' => $targetMonth]);
        }

        $label = $this->billingService->formatMonthLong($targetMonth);

        return redirect()
            ->route('residents.index')
            ->with('success', "{$updatedCount} unit warga berhasil disinkronkan lunas sampai dengan {$label}. Bulan berikutnya akan otomatis terpantau di menu Tunggakan.");
    }

    public function destroy(Resident $resident): RedirectResponse
    {
        $label = "{$resident->unit_code} ({$resident->name})";
        $resident->delete();

        return redirect()
            ->route('residents.index')
            ->with('success', "Data warga {$label} telah dihapus.");
    }

    public function downloadTemplate(): StreamedResponse
    {
        $startDefault = now()->startOfMonth()->subMonths(5)->format('Y-m');
        $prevDefault = $this->billingService->previousMonth();

        return response()->streamDownload(function () use ($startDefault, $prevDefault): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar Excel di Windows langsung membaca kolom dengan rapi
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'kode_unit',
                'kode_bayar',
                'blok',
                'nama_warga',
                'no_hp',
                'tarif_ipl',
                'mulai_ipl',
                'terakhir_bayar',
                'catatan',
            ]);

            fputcsv($handle, [
                'E-01',
                '001',
                'Blok E',
                'Andi Gunawan',
                '081234567890',
                '200000',
                $startDefault,
                $prevDefault,
                'Warga baru',
            ]);

            fputcsv($handle, [
                'E-02',
                '002',
                'Blok E',
                'Sari Kusuma',
                '081298765432',
                '250000',
                $startDefault,
                $prevDefault,
                '',
            ]);

            fclose($handle);
        }, 'template-impor-warga-lokaipl.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'csv_file.required' => 'Pilih file CSV warga yang ingin diimpor.',
            'csv_file.mimes' => 'Format file harus .csv (simpan Excel sebagai CSV UTF-8 atau CSV).',
            'csv_file.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        $file = $request->file('csv_file');

        if ($file === null) {
            return redirect()->back()->with('error', 'File CSV tidak terbaca.');
        }

        $rawContent = file_get_contents($file->getRealPath());

        if ($rawContent === false || trim($rawContent) === '') {
            return redirect()->back()->with('error', 'File CSV kosong.');
        }

        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent) ?? $rawContent;
        $lines = preg_split('/\r\n|\r|\n/', trim($rawContent)) ?: [];

        if (count($lines) < 2) {
            return redirect()->back()->with('error', 'File CSV harus memiliki baris header dan minimal 1 baris data warga.');
        }

        $headerLine = $lines[0];
        $delimiter = substr_count($headerLine, ';') > substr_count($headerLine, ',') ? ';' : ',';
        $headers = array_map(
            fn (string $h): string => mb_strtolower(trim(str_replace([' ', '-'], '_', $h))),
            str_getcsv($headerLine, $delimiter),
        );

        $defaultStartMonth = now()->startOfMonth()->subMonths(5)->format('Y-m');
        $createdCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;

        foreach (array_slice($lines, 1) as $line) {
            if (trim($line) === '') {
                continue;
            }

            $cells = str_getcsv($line, $delimiter);
            $row = [];

            foreach ($headers as $idx => $key) {
                $row[$key] = trim((string) ($cells[$idx] ?? ''));
            }

            $unitCode = strtoupper($row['kode_unit'] ?? $row['unit_code'] ?? $row['unit'] ?? $row['no_rumah'] ?? '');
            $paymentCode = trim((string) ($row['kode_bayar'] ?? $row['payment_code'] ?? ''));
            $name = $row['nama_warga'] ?? $row['nama'] ?? $row['name'] ?? '';
            $block = $row['blok'] ?? $row['block'] ?? '';

            if ($unitCode === '' || $name === '') {
                $skippedCount++;

                continue;
            }

            if ($block === '') {
                $prefix = explode('-', $unitCode)[0];
                $block = 'Blok '.strtoupper($prefix);
            }

            $phone = $row['no_hp'] ?? $row['hp'] ?? $row['telepon'] ?? $row['phone'] ?? $row['whatsapp'] ?? null;
            $feeRaw = preg_replace('/[^\d]/', '', $row['tarif_ipl'] ?? $row['tarif'] ?? $row['iuran'] ?? $row['monthly_fee'] ?? '');
            $monthlyFee = ($feeRaw !== '' && (int) $feeRaw >= 1000) ? (int) $feeRaw : 200000;

            $startMonth = $row['mulai_ipl'] ?? $row['start_billing_month'] ?? $row['mulai'] ?? '';

            if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $startMonth)) {
                $startMonth = $defaultStartMonth;
            }

            $lastPaidMonth = $row['terakhir_bayar'] ?? $row['last_paid_month'] ?? $row['lunas_sampai'] ?? '';

            if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $lastPaidMonth)) {
                $lastPaidMonth = null;
            }

            $notes = $row['catatan'] ?? $row['notes'] ?? null;

            $existing = Resident::query()->where('unit_code', $unitCode)->first();

            if ($existing !== null) {
                $existing->update([
                    'payment_code' => $paymentCode !== '' ? mb_substr($paymentCode, 0, 16) : $existing->payment_code,
                    'block' => $block,
                    'name' => $name,
                    'phone' => $phone !== '' ? $phone : null,
                    'monthly_fee' => $monthlyFee,
                    'start_billing_month' => $startMonth,
                    'last_paid_month' => $lastPaidMonth,
                    'is_active' => true,
                    'notes' => $notes !== '' ? $notes : null,
                ]);
                $updatedCount++;
            } else {
                Resident::query()->create([
                    'unit_code' => $unitCode,
                    'payment_code' => $paymentCode !== '' ? mb_substr($paymentCode, 0, 16) : null,
                    'block' => $block,
                    'name' => $name,
                    'phone' => $phone !== '' ? $phone : null,
                    'monthly_fee' => $monthlyFee,
                    'start_billing_month' => $startMonth,
                    'last_paid_month' => $lastPaidMonth,
                    'is_active' => true,
                    'notes' => $notes !== '' ? $notes : null,
                ]);
                $createdCount++;
            }
        }

        if ($createdCount === 0 && $updatedCount === 0) {
            return redirect()
                ->route('residents.index')
                ->with('error', 'Tidak ada baris warga yang valid untuk diimpor. Pastikan header sesuai template CSV.');
        }

        $summary = "Impor CSV selesai: {$createdCount} warga baru ditambahkan, {$updatedCount} diperbarui";

        if ($skippedCount > 0) {
            $summary .= ", {$skippedCount} baris dilewati";
        }

        return redirect()
            ->route('residents.index')
            ->with('success', $summary.'.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $selectedBlock = (string) $request->query('block', '');
        $query = Resident::query()->orderBy('block')->orderBy('unit_code');

        if ($selectedBlock !== '') {
            $query->where('block', $selectedBlock);
        }

        $residents = $query->get();
        $filename = 'data-warga-lokaipl-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($residents): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'kode_unit',
                'kode_bayar',
                'blok',
                'nama_warga',
                'no_hp',
                'tarif_ipl',
                'mulai_ipl',
                'terakhir_bayar',
                'catatan',
            ]);

            foreach ($residents as $res) {
                fputcsv($handle, [
                    $res->unit_code,
                    $res->payment_code ?? '',
                    $res->block,
                    $res->name,
                    $res->phone ?? '',
                    $res->monthly_fee,
                    $res->start_billing_month,
                    $res->last_paid_month ?? '',
                    $res->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
