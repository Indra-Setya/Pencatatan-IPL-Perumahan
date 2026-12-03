<?php

namespace Database\Factories;

use App\Models\IplPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IplPayment>
 */
class IplPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'receipt_number' => 'IPL-'.now()->format('Ym').'-'.strtoupper(fake()->unique()->bothify('###')),
            'billing_month' => now()->format('Y-m'),
            'amount' => 250000,
            'paid_at' => now()->toDateString(),
            'payment_method' => fake()->randomElement(['Transfer Bank', 'Virtual Account', 'QRIS', 'Tunai', 'E-Wallet']),
            'reference_code' => 'TRX-'.fake()->numerify('######'),
            'is_initial_sync' => false,
            'notes' => null,
        ];
    }
}
