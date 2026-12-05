<?php

namespace Database\Factories;

use App\Models\ClusterSetting;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ClusterSetting>
 */
class ClusterSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cluster_name' => 'Cluster Harmony',
            'bank_account_label' => 'Rekening Bank Kas Cluster',
            'opening_cash_balance' => 1500000,
            'opening_bank_balance' => 12500000,
            'admin_name' => 'Admin IPL Cluster',
            'chairman_rt1_name' => 'Ketua RT 001',
            'chairman_rt2_name' => 'Ketua RT 002',
            'public_transparency_enabled' => true,
            'public_token' => Str::lower(Str::random(16)),
        ];
    }
}
