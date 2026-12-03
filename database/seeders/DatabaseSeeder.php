<?php

namespace Database\Seeders;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\IplPayment;
use App\Models\IplProfile;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed personal homeowner IPL profile, historical payments up to last month (bulan lalu),
     * and realistic household expenses over the last 6 months.
     */
    public function run(): void
    {
        $now = now()->startOfMonth();
        $startBillingMonth = $now->copy()->subMonths(5)->format('Y-m');
        $lastMonth = $now->copy()->subMonth()->format('Y-m');

        // Personal household IPL profile — initialized as paid up to last month (bulan lalu)
        $profile = IplProfile::query()->firstOrCreate([], [
            'property_name' => 'Rumah Pribadi',
            'unit_label' => 'Blok B No. 12',
            'monthly_fee' => 250000,
            'due_day' => 10,
            'start_billing_month' => $startBillingMonth,
            'last_paid_month' => $lastMonth,
            'management_name' => 'Pengelola Cluster & Paguyuban RT',
            'notes' => 'Pembayaran awal sudah disiapkan sampai dengan bulan lalu. Bulan ini dan seterusnya akan otomatis muncul sebagai tagihan/tunggakan bila belum dibayar.',
        ]);

        // Seed personal IPL payment history from 5 months ago up to LAST MONTH (bulan lalu)
        // Current month is intentionally left unpaid so the user immediately sees 1 upcoming/overdue bill ready to pay!
        $cursor = Carbon::createFromFormat('Y-m', $startBillingMonth)->startOfMonth();
        $end = Carbon::createFromFormat('Y-m', $lastMonth)->startOfMonth();
        $methods = ['Transfer Bank', 'Virtual Account', 'QRIS', 'Transfer Bank', 'QRIS'];
        $idx = 0;

        while ($cursor->lessThanOrEqualTo($end)) {
            $ym = $cursor->format('Y-m');
            $ymClean = str_replace('-', '', $ym);

            IplPayment::query()->firstOrCreate(
                ['billing_month' => $ym],
                [
                    'receipt_number' => "IPL-{$ymClean}-001",
                    'amount' => $profile->monthly_fee,
                    'paid_at' => $cursor->copy()->day(min(7 + ($idx % 3), 28))->toDateString(),
                    'payment_method' => $methods[$idx % count($methods)],
                    'reference_code' => 'TRF-'.$ymClean.'-'.str_pad((string) ($idx + 11), 3, '0', STR_PAD_LEFT),
                    'is_initial_sync' => true,
                    'notes' => $ym === $lastMonth ? 'Pembayaran terakhir (s/d bulan lalu)' : 'Riwayat pembayaran awal',
                ],
            );

            $cursor->addMonth();
            $idx++;
        }

        // Household / Property Expense Categories
        $categories = [
            ['name' => 'Listrik & Token PLN', 'color' => '#F59E0B', 'icon' => 'zap'],
            ['name' => 'Air PDAM / WTP', 'color' => '#0EA5E9', 'icon' => 'droplets'],
            ['name' => 'Internet & WiFi', 'color' => '#8B5CF6', 'icon' => 'wifi'],
            ['name' => 'Perawatan & Perbaikan', 'color' => '#F97316', 'icon' => 'wrench'],
            ['name' => 'Iuran RT & Sampah', 'color' => '#14B8A6', 'icon' => 'home'],
            ['name' => 'Kebutuhan Rumah Lain', 'color' => '#EC4899', 'icon' => 'shopping-bag'],
        ];

        $categoryMap = [];

        foreach ($categories as $cat) {
            $categoryMap[$cat['name']] = ExpenseCategory::query()->firstOrCreate(
                ['name' => $cat['name']],
                ['color' => $cat['color'], 'icon' => $cat['icon']],
            );
        }

        $monthlyBaseExpenses = [
            ['Listrik & Token PLN', 'Isi Token Listrik PLN Bulanan', 450000, 'QRIS', 'PLN Mobile', 4],
            ['Air PDAM / WTP', 'Tagihan Air Bersih Rumah', 135000, 'Transfer Bank', 'PDAM / Pengelola Air', 8],
            ['Internet & WiFi', 'Langganan Internet Fiber Rumah', 345000, 'Transfer Bank', 'Biznet / IndiHome', 11],
            ['Iuran RT & Sampah', 'Kas RT & Retribusi Tambahan', 50000, 'Kas Tunai', 'Bendahara RT', 14],
        ];

        $extrasByOffset = [
            5 => [['Perawatan & Perbaikan', 'Servis & Cuci AC 2 Unit', 220000, 'Kas Tunai', 'Teknisi AC Jaya', 18]],
            4 => [['Kebutuhan Rumah Lain', 'Lampu LED & Perlengkapan Kebersihan', 165000, 'QRIS', 'Ace / Supermarket', 19]],
            3 => [['Perawatan & Perbaikan', 'Ganti Kran Air & Seal Wastafel', 140000, 'Kas Tunai', 'Toko Bangunan', 16]],
            2 => [['Kebutuhan Rumah Lain', 'Isi Ulang Gas & Galon Bulanan', 190000, 'Kas Tunai', 'Agen Sekitar', 21]],
            1 => [['Perawatan & Perbaikan', 'Perbaikan Engsel Pagar & Cat Ulang', 310000, 'Transfer Bank', 'Tukang Perumahan', 17]],
            0 => [['Listrik & Token PLN', 'Isi Token Listrik Awal Bulan', 400000, 'QRIS', 'PLN Mobile', 2]],
        ];

        $counters = [];

        for ($offset = 5; $offset >= 0; $offset--) {
            $monthDate = $now->copy()->subMonths($offset);
            $ymClean = $monthDate->format('Ym');
            $maxDay = $offset === 0 ? max(1, (int) now()->day) : 25;

            $items = $offset === 0
                ? [
                    ...$extrasByOffset[0],
                    ['Air PDAM / WTP', 'Tagihan Air Bersih Bulan Ini', 140000, 'Transfer Bank', 'PDAM / Pengelola Air', min(3, $maxDay)],
                ]
                : [...$monthlyBaseExpenses, ...($extrasByOffset[$offset] ?? [])];

            foreach ($items as [$catName, $title, $amount, $method, $vendor, $day]) {
                $counters[$ymClean] = ($counters[$ymClean] ?? 0) + 1;
                $spentDate = $monthDate->copy()->day(min($day, $maxDay))->toDateString();

                Expense::query()->firstOrCreate(
                    ['reference_number' => sprintf('OUT-%s-%03d', $ymClean, $counters[$ymClean])],
                    [
                        'expense_category_id' => $categoryMap[$catName]->id,
                        'title' => $title,
                        'amount' => $amount,
                        'spent_at' => $spentDate,
                        'payment_method' => $method,
                        'vendor' => $vendor,
                        'notes' => null,
                    ],
                );
            }
        }
    }
}
