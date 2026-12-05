<?php

namespace Database\Factories;

use App\Models\Resident;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Resident>
 */
class ResidentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $blockLetter = fake()->randomElement(['A', 'B', 'C', 'D']);
        $unitNumber = str_pad((string) fake()->unique()->numberBetween(1, 99), 2, '0', STR_PAD_LEFT);
        $lastMonth = now()->subMonth()->format('Y-m');
        $startMonth = now()->subMonths(5)->format('Y-m');

        return [
            'unit_code' => "{$blockLetter}-{$unitNumber}",
            'block' => "Blok {$blockLetter}",
            'name' => fake()->name(),
            'phone' => '08'.fake()->numerify('##########'),
            'monthly_fee' => fake()->randomElement([150000, 200000, 250000]),
            'start_billing_month' => $startMonth,
            'last_paid_month' => $lastMonth,
            'is_active' => true,
            'notes' => null,
        ];
    }
}
