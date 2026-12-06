<?php

namespace App\Console\Commands;

use App\Models\ClusterSetting;
use App\Models\Expense;
use App\Models\IplPayment;
use App\Models\Resident;
use App\Services\IplBillingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CleanKeepMonthCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'ipl:clean-keep-month
        {month? : Bulan yang dipertahankan (format YYYY-MM, default bulan berjalan)}
        {--keep-residents : Pertahankan daftar warga aktif (hanya hapus transaksi lama & reset mulai tagih ke bulan berjalan)}
        {--reset-opening : Ikut reset saldo awal (opening cash & bank) menjadi Rp 0}
        {--dry-run : Simulasi saja tanpa mengubah database}
        {--force : Lewati konfirmasi interaktif}';

    /**
     * @var string
     */
    protected $description = 'Bersihkan seluruh data impor PDF & transaksi di luar bulan berjalan agar pembukuan fresh dari bulan ini saja';

    public function handle(IplBillingService $billingService): int
    {
        $month = (string) ($this->argument('month') ?: $billingService->currentMonth());

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) !== 1) {
            $this->error("Format bulan tidak valid: {$month}. Gunakan format YYYY-MM (contoh: 2026-12).");

            return self::FAILURE;
        }

        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->toDateString();
        $monthEnd = Carbon::createFromFormat('Y-m', $month)->endOfMonth()->toDateString();
        $monthLabel = $billingService->formatMonthLong($month);
        $keepResidents = (bool) $this->option('keep-residents');
        $resetOpening = (bool) $this->option('reset-opening');
        $dryRun = (bool) $this->option('dry-run');

        $paymentsToDeleteQuery = IplPayment::query()
            ->where(function (Builder $query) use ($monthStart, $monthEnd): void {
                $query->where('reference_code', 'PDF-IMP')
                    ->orWhereDate('paid_at', '<', $monthStart)
                    ->orWhereDate('paid_at', '>', $monthEnd);
            });

        $paymentsToKeepQuery = IplPayment::query()
            ->where(function (Builder $query): void {
                $query->whereNull('reference_code')
                    ->orWhere('reference_code', '!=', 'PDF-IMP');
            })
            ->whereDate('paid_at', '>=', $monthStart)
            ->whereDate('paid_at', '<=', $monthEnd);

        $expensesToDeleteQuery = Expense::query()
            ->where(function (Builder $query) use ($monthStart, $monthEnd): void {
                $query->whereDate('spent_at', '<', $monthStart)
                    ->orWhereDate('spent_at', '>', $monthEnd);
            });

        $expensesToKeepQuery = Expense::query()
            ->whereDate('spent_at', '>=', $monthStart)
            ->whereDate('spent_at', '<=', $monthEnd);

        $deletePaymentsCount = (clone $paymentsToDeleteQuery)->count();
        $deletePaymentsTotal = (int) (clone $paymentsToDeleteQuery)->sum('amount');
        $keepPaymentsCount = (clone $paymentsToKeepQuery)->count();
        $keepPaymentsTotal = (int) (clone $paymentsToKeepQuery)->sum('amount');

        $deleteExpensesCount = (clone $expensesToDeleteQuery)->count();
        $deleteExpensesTotal = (int) (clone $expensesToDeleteQuery)->sum('amount');
        $keepExpensesCount = (clone $expensesToKeepQuery)->count();
        $keepExpensesTotal = (int) (clone $expensesToKeepQuery)->sum('amount');

        $keptPaymentResidentIds = (clone $paymentsToKeepQuery)
            ->distinct()
            ->pluck('resident_id')
            ->all();

        $residentsToDeleteQuery = $this->buildResidentsToDeleteQuery(
            $keptPaymentResidentIds,
            $monthStart,
            $keepResidents,
        );

        $deleteResidentsCount = (clone $residentsToDeleteQuery)->count();
        $totalResidentsCount = Resident::query()->count();
        $keepResidentsCount = $totalResidentsCount - $deleteResidentsCount;

        $this->newLine();
        $this->info('Ringkasan Pembersihan Database LokaIPL ('.config('database.default').')');
        $this->line("Periode dipertahankan : {$monthLabel} ({$monthStart} s/d {$monthEnd})");
        $this->line('Mode warga            : '.($keepResidents ? 'Pertahankan daftar warga aktif' : 'Fresh — hapus warga impor PDF / tanpa transaksi bulan ini'));
        $this->line('Reset saldo awal      : '.($resetOpening ? 'Ya (Kas & Bank = Rp 0)' : 'Tidak (tetap seperti pengaturan)'));
        $this->newLine();

        $this->table(
            ['Data', 'Akan Dihapus', 'Akan Dipertahankan'],
            [
                [
                    'Pembayaran IPL',
                    "{$deletePaymentsCount} transaksi ({$billingService->formatRupiah($deletePaymentsTotal)})",
                    "{$keepPaymentsCount} transaksi ({$billingService->formatRupiah($keepPaymentsTotal)})",
                ],
                [
                    'Pengeluaran Kas',
                    "{$deleteExpensesCount} pos ({$billingService->formatRupiah($deleteExpensesTotal)})",
                    "{$keepExpensesCount} pos ({$billingService->formatRupiah($keepExpensesTotal)})",
                ],
                [
                    'Data Warga / Unit',
                    "{$deleteResidentsCount} unit",
                    "{$keepResidentsCount} unit",
                ],
            ],
        );

        if ($dryRun) {
            $this->warn('[DRY-RUN] Tidak ada data yang diubah. Jalankan tanpa --dry-run untuk mengeksekusi.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Lanjutkan pembersihan data di luar {$monthLabel}?", true)) {
            $this->warn('Dibatalkan. Tidak ada data yang diubah.');

            return self::SUCCESS;
        }

        DB::transaction(function () use (
            $paymentsToDeleteQuery,
            $expensesToDeleteQuery,
            $residentsToDeleteQuery,
            $month,
            $resetOpening,
            $billingService,
        ): void {
            (clone $paymentsToDeleteQuery)->delete();
            (clone $expensesToDeleteQuery)->delete();
            (clone $residentsToDeleteQuery)->delete();

            Resident::query()->with('payments')->each(function (Resident $resident) use ($month, $billingService): void {
                $minBillingMonth = $resident->payments->min('billing_month');
                $targetStart = $resident->start_billing_month;

                if ($minBillingMonth !== null && $minBillingMonth < $month) {
                    $targetStart = $minBillingMonth;
                } elseif ($targetStart < $month) {
                    $targetStart = $month;
                }

                $resident->update([
                    'start_billing_month' => $targetStart,
                    'last_paid_month' => null,
                ]);

                $billingService->advanceLastPaidMonthContiguously($resident);
            });

            if ($resetOpening) {
                ClusterSetting::query()->update([
                    'opening_cash_balance' => 0,
                    'opening_bank_balance' => 0,
                ]);
            }
        });

        $this->info("Selesai! Database sudah bersih — hanya menyisakan data {$monthLabel}.");

        return self::SUCCESS;
    }

    /**
     * @param  list<int>  $keptPaymentResidentIds
     * @return Builder<Resident>
     */
    private function buildResidentsToDeleteQuery(
        array $keptPaymentResidentIds,
        string $monthStart,
        bool $keepResidents,
    ): Builder {
        $query = Resident::query();

        if (count($keptPaymentResidentIds) > 0) {
            $query->whereNotIn('id', $keptPaymentResidentIds);
        }

        if ($keepResidents) {
            return $query->where('is_active', false);
        }

        return $query->where(function (Builder $sub) use ($monthStart): void {
            $sub->where('is_active', false)
                ->orWhere('notes', 'like', '%impor PDF%')
                ->orWhere('created_at', '<', $monthStart);
        });
    }
}
