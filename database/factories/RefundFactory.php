<?php

namespace Database\Factories;

use App\Enums\ContractStatus;
use App\Models\Contract;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Refund>
 */
class RefundFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contract_id' => Contract::factory()->state(['status' => ContractStatus::Canceled]),
            'amount' => fake()->randomFloat(2, 20, 900),
            'method' => 'pix',
            'refunder_id' => User::factory(),
            'canceled_contract' => false,
        ];
    }
}
