<?php

namespace Database\Factories;

use App\Enums\LicenseCategory;
use App\Enums\State;
use App\Models\Driver;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Driver>
 */
class DriverFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'birth_date' => fake()->dateTimeBetween('-65 years', '-22 years')->format('Y-m-d'),
            'registration_number' => fake()->unique()->numerify('########'),
            'cpf' => fake('pt_BR')->unique()->cpf(false),
            'rg' => fake()->numerify('##########'),
            'zip_code' => '96015190',
            'street' => 'Rua Major Cícero de Góes Monteiro',
            'street_number' => (string) fake()->numberBetween(1, 2000),
            'city' => 'Pelotas',
            'state' => State::RS,
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('539########'),
            'license_number' => fake()->unique()->numerify('###########'),
            'license_category' => LicenseCategory::D,
            'license_expires_at' => now()->addYears(3)->endOfMonth()->toDateString(),
        ];
    }

    public function withoutLicense(): static
    {
        return $this->state(['license_number' => null, 'license_category' => null, 'license_expires_at' => null]);
    }
}
