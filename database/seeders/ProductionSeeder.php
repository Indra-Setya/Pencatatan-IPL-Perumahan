<?php

namespace Database\Seeders;

use App\Models\ClusterSetting;
use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ProductionSeeder extends Seeder
{
    /**
     * Clean production seeder for Neon PostgreSQL (Admin / Pengelola Cluster).
     * Seeds default cluster profile + operational expense categories — zero dummy residents or transactions.
     */
    public function run(): void
    {
        ClusterSetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'cluster_name' => 'Cluster Harmony',
                'bank_account_label' => 'Rekening Bank Kas Cluster',
                'opening_cash_balance' => 0,
                'opening_bank_balance' => 0,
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

        foreach ($categories as $cat) {
            ExpenseCategory::query()->firstOrCreate(
                ['name' => $cat['name']],
                ['color' => $cat['color'], 'icon' => $cat['icon'], 'group_type' => $cat['group_type']],
            );
        }
    }
}
