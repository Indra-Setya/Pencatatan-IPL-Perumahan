<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use App\Models\IplProfile;
use Illuminate\Database\Seeder;

class ProductionSeeder extends Seeder
{
    /**
     * Clean production seeder for Neon PostgreSQL (or fresh personal install).
     * Seeds ONLY default household expense categories and a clean initial IPL profile
     * initialized as paid up to last month — with zero dummy transactions.
     */
    public function run(): void
    {
        $now = now()->startOfMonth();
        $lastMonth = $now->copy()->subMonth()->format('Y-m');

        IplProfile::query()->firstOrCreate([], [
            'property_name' => 'Rumah Pribadi',
            'unit_label' => null,
            'monthly_fee' => 250000,
            'due_day' => 10,
            'start_billing_month' => $lastMonth,
            'last_paid_month' => $lastMonth,
            'management_name' => 'Pengelola Lingkungan / RT',
            'notes' => 'Silakan sesuaikan nama rumah, tarif IPL, dan bulan pembayaran terakhir di menu Tunggakan & Jadwal.',
        ]);

        $categories = [
            ['name' => 'Listrik & Token PLN', 'color' => '#F59E0B', 'icon' => 'zap'],
            ['name' => 'Air PDAM / WTP', 'color' => '#0EA5E9', 'icon' => 'droplets'],
            ['name' => 'Internet & WiFi', 'color' => '#8B5CF6', 'icon' => 'wifi'],
            ['name' => 'Perawatan & Perbaikan', 'color' => '#F97316', 'icon' => 'wrench'],
            ['name' => 'Iuran RT & Sampah', 'color' => '#14B8A6', 'icon' => 'home'],
            ['name' => 'Kebutuhan Rumah Lain', 'color' => '#EC4899', 'icon' => 'shopping-bag'],
        ];

        foreach ($categories as $cat) {
            ExpenseCategory::query()->firstOrCreate(
                ['name' => $cat['name']],
                ['color' => $cat['color'], 'icon' => $cat['icon']],
            );
        }
    }
}
