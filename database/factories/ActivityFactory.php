<?php

namespace Database\Factories;

use App\Enums\ActivityAction;
use App\Enums\ActivityModule;
use App\Models\Activity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => fake()->numberBetween(1000, 9999),
            'user_name' => fake()->name(),
            'action' => ActivityAction::Updated,
            'module' => ActivityModule::Drivers,
            'description' => 'Editou o motorista '.fake()->name(),
            'details' => 'Dados alterados: Telefone',
            'ip_address' => '127.0.0.1',
        ];
    }
}
