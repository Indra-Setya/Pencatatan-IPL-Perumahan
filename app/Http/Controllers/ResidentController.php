<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreResidentRequest;
use App\Http\Requests\UpdateResidentRequest;
use App\Models\Resident;
use App\Services\IplBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
                $haystack = mb_strtolower($summary['resident']->name.' '.$summary['resident']->unit_code.' '.$summary['resident']->block);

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
}
