<?php

namespace Database\Factories;

use App\Enums\TripRule;
use App\Enums\TripStatus;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Trip>
 */
class TripFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $departure = now()->addDays(fake()->numberBetween(3, 60))->setTime(fake()->numberBetween(5, 20), 0);

        return [
            'name' => fake()->randomElement(['ChocoFest', 'Beto Carrero', 'Prova FURG']),
            'status' => TripStatus::InProgress,
            'rule' => TripRule::Tourism,
            'origin' => 'Pelotas',
            'destination' => fake()->randomElement(['Gramado', 'Rio Grande', 'Balneário Camboriú']),
            'departure_at' => $departure,
            'arrival_at' => $departure->copy()->addHours(6),
            'ticket_price' => fake()->randomFloat(2, 20, 400),
            'vehicle_id' => Vehicle::factory(),
            'driver_id' => Driver::factory(),
        ];
    }
}
