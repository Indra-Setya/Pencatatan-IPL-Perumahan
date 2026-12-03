<?php

namespace Database\Factories;

use App\Models\IplProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IplProfile>
 */
class IplProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_name' => 'Rumah Pribadi',
            'unit_label' => 'Blok B No. 12',
            'monthly_fee' => 250000,
            'due_day' => 10,
            'start_billing_month' => now()->subMonths(5)->format('Y-m'),
            'last_paid_month' => now()->subMonth()->format('Y-m'),
            'management_name' => 'Pengelola Cluster / RT',
            'notes' => null,
        ];
    }
}
