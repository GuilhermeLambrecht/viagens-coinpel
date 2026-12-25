<?php

namespace Database\Factories;

use App\Enums\ContractStatus;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contract>
 */
class ContractFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'trip_id' => Trip::factory(),
            'price' => fake()->randomFloat(2, 20, 900),
            'status' => ContractStatus::Pending,
        ];
    }

    /**
     * Um pagamento só, no valor do contrato, que vence no dia da saída. Já foi recebido se o contrato está pago.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Contract $contract) {
            if ($contract->price > 0) {
                Payment::factory()
                    ->when($contract->status === ContractStatus::Paid, fn (PaymentFactory $factory) => $factory->received())
                    ->createQuietly(['contract_id' => $contract->id, 'amount' => $contract->price, 'due_date' => $contract->trip->departure_at]);
            }
        });
    }
}
