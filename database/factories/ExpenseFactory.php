<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_category_id' => ExpenseCategory::factory(),
            'reference_number' => 'OUT-'.now()->format('Ym').'-'.strtoupper(fake()->unique()->bothify('####')),
            'title' => fake()->sentence(4),
            'amount' => fake()->randomElement([150000, 350000, 500000, 750000, 1200000]),
            'spent_at' => now()->toDateString(),
            'payment_method' => fake()->randomElement(['Kas Tunai', 'Transfer Bank', 'QRIS']),
            'vendor' => fake()->company(),
            'notes' => null,
        ];
    }
}
