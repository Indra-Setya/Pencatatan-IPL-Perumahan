<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ProductionSeeder extends Seeder
{
    /**
     * Clean production seeder for Neon PostgreSQL (Admin / Pengelola Cluster).
     * Seeds ONLY default operational expense categories — zero dummy residents or transactions.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Keamanan & Satpam', 'color' => '#10B981', 'icon' => 'shield'],
            ['name' => 'Kebersihan & Sampah', 'color' => '#14B8A6', 'icon' => 'sparkles'],
            ['name' => 'Perawatan Fasilitas', 'color' => '#F59E0B', 'icon' => 'wrench'],
            ['name' => 'Listrik PJU & Air Umum', 'color' => '#0EA5E9', 'icon' => 'zap'],
            ['name' => 'Operasional & ATK', 'color' => '#F97316', 'icon' => 'file-text'],
            ['name' => 'Sosial & Lingkungan', 'color' => '#8B5CF6', 'icon' => 'heart-handshake'],
        ];

        foreach ($categories as $cat) {
            ExpenseCategory::query()->firstOrCreate(
                ['name' => $cat['name']],
                ['color' => $cat['color'], 'icon' => $cat['icon']],
            );
        }
    }
}
