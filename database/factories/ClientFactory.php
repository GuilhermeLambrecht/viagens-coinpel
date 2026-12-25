<?php

namespace Database\Factories;

use App\Enums\State;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'birth_date' => fake()->dateTimeBetween('-80 years', '-20 years')->format('Y-m-d'),
            'cpf' => fake('pt_BR')->unique()->cpf(false),
            'phone' => fake()->numerify('539########'),
            'email' => fake()->safeEmail(),
            'city' => 'Pelotas',
            'state' => State::RS,
        ];
    }
}
