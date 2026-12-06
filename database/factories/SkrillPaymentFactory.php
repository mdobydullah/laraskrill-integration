<?php

namespace Database\Factories;

use App\Models\SkrillPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SkrillPayment>
 */
class SkrillPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $invoiceId = 'INV_'.fake()->unique()->bothify('??########');

        return [
            'transaction_id' => $invoiceId,
            'mb_transaction_id' => (string) fake()->randomNumber(9, true),
            'invoice_id' => $invoiceId,
            'order_from' => 'LaraSkrill Demo',
            'customer_email' => fake()->safeEmail(),
            'biller_email' => fake()->safeEmail(),
            'customer_id' => (string) fake()->randomNumber(4),
            'amount' => '10.50',
            'currency' => 'USD',
            'status' => 'Processed',
        ];
    }

    /**
     * Payment still waiting for Skrill confirmation.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => 'Pending']);
    }
}
