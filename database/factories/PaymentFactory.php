<?php

namespace Database\Factories;

use App\Models\Contract;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contract_id' => Contract::factory(),
            'amount' => fake()->randomFloat(2, 20, 900),
            'due_date' => today()->addWeek(),
        ];
    }

    public function received(): static
    {
        return $this->state(['received_at' => now(), 'method' => 'pix']);
    }
}
