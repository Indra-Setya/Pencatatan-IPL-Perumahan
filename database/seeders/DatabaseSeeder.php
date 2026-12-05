<?php

namespace Database\Seeders;

use App\Models\ClusterSetting;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\IplPayment;
use App\Models\Resident;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed realistic Admin/Pengelola Cluster IPL data:
     * - 6 vibrant operational expense categories
     * - 24 residents (Blok A–D) with most paid up to last month (bulan lalu),
     *   some already paid this month, some with 1–3 months arrears,
     *   and 2 units with multi-year old arrears (to showcase 2024, 2025, Jan 26... grouping)
     * - 6 months of operational cluster expenses
     */
    public function run(): void
    {
        ClusterSetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'cluster_name' => 'Cluster Harmony',
                'bank_account_label' => 'Bank Mandiri Kas Cluster',
                'opening_cash_balance' => 1500000,
                'opening_bank_balance' => 12500000,
                'admin_name' => 'Admin IPL',
                'chairman_rt1_name' => 'Ketua RT 001',
                'chairman_rt2_name' => 'Ketua RT 002',
            ],
        );

        $categories = [
            ['name' => 'Keamanan & Satpam', 'color' => '#10B981', 'icon' => 'shield', 'group_type' => 'rutin'],
            ['name' => 'Kebersihan & Sampah', 'color' => '#14B8A6', 'icon' => 'sparkles', 'group_type' => 'rutin'],
            ['name' => 'Perawatan Fasilitas', 'color' => '#F59E0B', 'icon' => 'wrench', 'group_type' => 'non_rutin'],
            ['name' => 'Listrik PJU & Air Umum', 'color' => '#0EA5E9', 'icon' => 'zap', 'group_type' => 'rutin'],
            ['name' => 'Operasional & ATK', 'color' => '#F97316', 'icon' => 'file-text', 'group_type' => 'rutin'],
            ['name' => 'Sosial & Lingkungan', 'color' => '#8B5CF6', 'icon' => 'heart-handshake', 'group_type' => 'non_rutin'],
        ];

        $categoryMap = [];

        foreach ($categories as $cat) {
            $categoryMap[$cat['name']] = ExpenseCategory::query()->firstOrCreate(
                ['name' => $cat['name']],
                ['color' => $cat['color'], 'icon' => $cat['icon'], 'group_type' => $cat['group_type']],
            );
        }

        $now = now()->startOfMonth();
        $startBillingMonth = $now->copy()->subMonths(5)->format('Y-m');
        $currentMonth = $now->format('Y-m');
        $prevMonth = $now->copy()->subMonth()->format('Y-m');
        $twoMonthsAgo = $now->copy()->subMonths(2)->format('Y-m');
        $lastYearEnd = ($now->year - 1).'-12';
        $twoYearsAgoEnd = ($now->year - 2).'-12';
        $threeYearsAgoStart = ($now->year - 3).'-01';

        /**
         * mode:
         *  'current'  = lunas s/d bulan ini
         *  'last'     = lunas s/d bulan lalu (siap ditagih bulan ini)
         *  'minus2'   = terakhir bayar 2 bulan lalu (menunggak 2 bulan)
         *  'old_1yr'  = terakhir bayar Des 2 tahun lalu (menunggak 1 tahun penuh + tahun ini)
         *  'old_2yr'  = terakhir bayar Des 3 tahun lalu (menunggak 2 tahun penuh + tahun ini)
         */
        $residentSeeds = [
            // Blok A - Rp 200.000
            ['A-01', 'Blok A', 'Hendra Wijaya', '081234560101', 200000, 'current'],
            ['A-02', 'Blok A', 'Ratna Kusuma', '081234560102', 200000, 'current'],
            ['A-03', 'Blok A', 'Bambang Sutrisno', '081234560103', 200000, 'last'],
            ['A-04', 'Blok A', 'Dewi Anggraini', '081234560104', 200000, 'current'],
            ['A-05', 'Blok A', 'Agus Pratama', '081234560105', 200000, 'minus2'],
            ['A-06', 'Blok A', 'Nadia Permata', '081234560106', 200000, 'last'],

            // Blok B - Rp 200.000
            ['B-01', 'Blok B', 'Fajar Ramadhan', '081234560201', 200000, 'current'],
            ['B-02', 'Blok B', 'Siti Rahmawati', '081234560202', 200000, 'last'],
            ['B-03', 'Blok B', 'Dedi Kurniawan', '081234560203', 200000, 'old_2yr'],
            ['B-04', 'Blok B', 'Lestari Wulandari', '081234560204', 200000, 'current'],
            ['B-05', 'Blok B', 'Rizky Saputra', '081234560205', 200000, 'last'],
            ['B-06', 'Blok B', 'Yuniarti Hasan', '081234560206', 200000, 'current'],

            // Blok C - Rp 250.000
            ['C-01', 'Blok C', 'Irwan Santoso', '081234560301', 250000, 'current'],
            ['C-02', 'Blok C', 'Maya Puspitasari', '081234560302', 250000, 'current'],
            ['C-03', 'Blok C', 'Taufik Hidayat', '081234560303', 250000, 'minus2'],
            ['C-04', 'Blok C', 'Kartika Sari', '081234560304', 250000, 'last'],
            ['C-05', 'Blok C', 'Eko Prasetyo', '081234560305', 250000, 'current'],
            ['C-06', 'Blok C', 'Indah Melati', '081234560306', 250000, 'last'],

            // Blok D - Rp 150.000
            ['D-01', 'Blok D', 'Wahyu Nugroho', '081234560401', 150000, 'current'],
            ['D-02', 'Blok D', 'Rina Oktaviani', '081234560402', 150000, 'last'],
            ['D-03', 'Blok D', 'Joko Susilo', '081234560403', 150000, 'old_1yr'],
            ['D-04', 'Blok D', 'Putri Handayani', '081234560404', 150000, 'current'],
            ['D-05', 'Blok D', 'Arif Wibowo', '081234560405', 150000, 'minus2'],
            ['D-06', 'Blok D', 'Fitriani Nur', '081234560406', 150000, 'current'],
        ];

        $paymentMethods = ['Transfer Bank', 'Virtual Account', 'QRIS', 'Tunai', 'E-Wallet'];
        $receiptCounters = [];

        foreach ($residentSeeds as $idx => [$unitCode, $block, $name, $phone, $fee, $mode]) {
            $resStart = in_array($mode, ['old_1yr', 'old_2yr'], true) ? $threeYearsAgoStart : $startBillingMonth;
            $lastPaidMonth = match ($mode) {
                'current' => $currentMonth,
                'last' => $prevMonth,
                'minus2' => $twoMonthsAgo,
                'old_1yr' => $twoYearsAgoEnd,
                default => ($now->year - 3).'-12',
            };

            $resident = Resident::query()->create([
                'unit_code' => $unitCode,
                'block' => $block,
                'name' => $name,
                'phone' => $phone,
                'monthly_fee' => $fee,
                'start_billing_month' => $resStart,
                'last_paid_month' => $lastPaidMonth,
                'is_active' => true,
                'notes' => $mode === 'last' ? 'Pembayaran awal tersinkron s/d bulan lalu' : null,
            ]);

            if (in_array($mode, ['old_1yr', 'old_2yr'], true)) {
                continue;
            }

            $cursor = Carbon::createFromFormat('Y-m', $startBillingMonth)->startOfMonth();
            $end = Carbon::createFromFormat('Y-m', $lastPaidMonth)->startOfMonth();

            while ($cursor->lessThanOrEqualTo($end)) {
                $ym = $cursor->format('Y-m');
                $ymClean = str_replace('-', '', $ym);
                $receiptCounters[$ymClean] = ($receiptCounters[$ymClean] ?? 0) + 1;

                $dayOfMonth = min(($idx % 12) + 2, $ym === $currentMonth ? max(1, (int) now()->day) : 20);
                $paidAt = $cursor->copy()->day($dayOfMonth)->toDateString();

                IplPayment::query()->create([
                    'resident_id' => $resident->id,
                    'receipt_number' => sprintf('IPL-%s-%04d', $ymClean, $receiptCounters[$ymClean]),
                    'billing_month' => $ym,
                    'amount' => $fee,
                    'paid_at' => $paidAt,
                    'payment_method' => $paymentMethods[($idx + $cursor->month) % count($paymentMethods)],
                    'reference_code' => 'TRF-'.$ymClean.'-'.str_pad((string) $receiptCounters[$ymClean], 3, '0', STR_PAD_LEFT),
                    'is_initial_sync' => $ym < $currentMonth,
                    'notes' => $ym === $prevMonth ? 'Lunas s/d bulan lalu' : null,
                ]);

                $cursor->addMonth();
            }
        }

        // Seed 6 months of realistic Cluster / RT operational expenses
        $expenseTemplates = [
            ['Keamanan & Satpam', 'Honor Tim Satpam Cluster (2 Shift)', 1600000, 'Transfer Bank', 'Koordinator Keamanan', 5],
            ['Kebersihan & Sampah', 'Retribusi Pengangkutan Sampah & Sapu Jalan', 650000, 'Kas Tunai', 'Petugas Kebersihan RW', 8],
            ['Listrik PJU & Air Umum', 'Tagihan Listrik PJU & Pos Satpam', 420000, 'QRIS', 'PLN Pascabayar', 12],
            ['Perawatan Fasilitas', 'Perawatan Taman & Pangkas Pohon', 350000, 'Kas Tunai', 'Pak Darto Taman', 15],
        ];

        $extraExpensesByOffset = [
            5 => [
                ['Perawatan Fasilitas', 'Pengecatan Portal Gerbang Utama', 580000, 'Transfer Bank', 'Toko Bangunan Jaya', 18],
                ['Operasional & ATK', 'Cetak Buku Kwitansi & Stempel RT', 175000, 'Kas Tunai', 'Percetakan Prisma', 20],
            ],
            4 => [
                ['Sosial & Lingkungan', 'Fogging Nyamuk & Kerja Bakti', 480000, 'Transfer Bank', 'Klinik Lingkungan Sehat', 19],
                ['Operasional & ATK', 'Konsumsi Rapat Warga Bulanan', 210000, 'Kas Tunai', 'Katering Bu Sari', 22],
            ],
            3 => [
                ['Perawatan Fasilitas', 'Perbaikan Lampu LED Taman Blok B & C', 440000, 'QRIS', 'Elektronik Mandiri', 16],
                ['Operasional & ATK', 'Internet CCTV & WiFi Pos Keamanan', 260000, 'Transfer Bank', 'Biznet Home', 21],
            ],
            2 => [
                ['Perawatan Fasilitas', 'Pembersihan Saluran Drainase Blok A-D', 620000, 'Kas Tunai', 'Tim Perawatan Lingkungan', 14],
                ['Sosial & Lingkungan', 'Santunan & Dana Sosial Warga', 300000, 'Transfer Bank', 'Kas Sosial RW', 24],
            ],
            1 => [
                ['Perawatan Fasilitas', 'Penggantian Sensor Palang Otomatis', 510000, 'Transfer Bank', 'CV Akses Mandiri', 17],
                ['Operasional & ATK', 'Kertas, Map & Internet Pos Satpam', 245000, 'QRIS', 'IndiHome / ATK', 21],
            ],
            0 => [
                ['Operasional & ATK', 'Langganan Internet CCTV Pos Satpam', 260000, 'Transfer Bank', 'Biznet Home', 2],
                ['Perawatan Fasilitas', 'Perbaikan Lampu Portal Gerbang Utama', 325000, 'Kas Tunai', 'Teknisi Listrik Cluster', 3],
            ],
        ];

        $expenseCounters = [];

        for ($offset = 5; $offset >= 0; $offset--) {
            $monthDate = $now->copy()->subMonths($offset);
            $ymClean = $monthDate->format('Ym');
            $maxDay = $offset === 0 ? max(1, (int) now()->day) : 25;

            $items = $offset === 0
                ? [
                    ['Keamanan & Satpam', 'Honor Tim Satpam Cluster (Termin 1)', 1200000, 'Transfer Bank', 'Koordinator Keamanan', min(2, $maxDay)],
                    ['Kebersihan & Sampah', 'Retribusi Pengangkutan Sampah Bulanan', 650000, 'Kas Tunai', 'Petugas Kebersihan RW', min(3, $maxDay)],
                    ...$extraExpensesByOffset[0],
                ]
                : [...$expenseTemplates, ...($extraExpensesByOffset[$offset] ?? [])];

            foreach ($items as [$catName, $title, $amount, $method, $vendor, $day]) {
                $expenseCounters[$ymClean] = ($expenseCounters[$ymClean] ?? 0) + 1;
                $spentDate = $monthDate->copy()->day(min($day, $maxDay))->toDateString();

                Expense::query()->create([
                    'expense_category_id' => $categoryMap[$catName]->id,
                    'reference_number' => sprintf('OUT-%s-%04d', $ymClean, $expenseCounters[$ymClean]),
                    'title' => $title,
                    'amount' => $amount,
                    'spent_at' => $spentDate,
                    'payment_method' => $method,
                    'vendor' => $vendor,
                    'notes' => null,
                ]);
            }
        }
    }
}
