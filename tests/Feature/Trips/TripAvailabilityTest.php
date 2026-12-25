<?php

namespace Tests\Feature\Trips;

use App\Enums\ContractStatus;
use App\Enums\LicenseCategory;
use App\Enums\TripStatus;
use App\Models\Contract;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TripAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private const VEHICLE_IS_BUSY = 'Este veículo já está na viagem ChocoFest, de 30/03/2027 08:00 até 30/03/2027 14:00.';

    private const DRIVER_IS_BUSY = 'Este motorista já está na viagem ChocoFest, de 30/03/2027 08:00 até 30/03/2027 14:00.';

    private Vehicle $vehicle;

    private Driver $driver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');

        $this->vehicle = Vehicle::factory()->create();
        $this->driver = Driver::factory()->create(['license_expires_at' => '2027-12-31']);

        $this->actingAs(User::factory()->create());
    }

    public function test_vehicle_cannot_be_in_two_trips_at_the_same_time(): void
    {
        $this->chocoFest(['driver_id' => Driver::factory()]);

        $this->post('/trips', $this->validData())
            ->assertSessionHasErrors(['vehicle_id' => self::VEHICLE_IS_BUSY])
            ->assertSessionDoesntHaveErrors('driver_id');

        $this->assertDatabaseCount('trips', 1);
    }

    public function test_driver_cannot_be_in_two_trips_at_the_same_time(): void
    {
        $this->chocoFest(['vehicle_id' => Vehicle::factory()]);

        $this->post('/trips', $this->validData())
            ->assertSessionHasErrors(['driver_id' => self::DRIVER_IS_BUSY])
            ->assertSessionDoesntHaveErrors('vehicle_id');

        $this->assertDatabaseCount('trips', 1);
    }

    public function test_message_appears_on_the_page_and_the_choices_stay(): void
    {
        $this->chocoFest();

        $response = $this->from('/trips/create')->followingRedirects()->post('/trips', $this->validData())
            ->assertSee(self::VEHICLE_IS_BUSY)
            ->assertSee(self::DRIVER_IS_BUSY)
            ->assertSee('value="Beto Carrero"', false);

        $this->assertMatchesRegularExpression("/value=\"{$this->vehicle->id}\"\s+selected/", $response->getContent());
    }

    #[TestWith(['06:00', '08:01'], 'chega um minuto depois da saída da outra')]
    #[TestWith(['13:59', '16:00'], 'sai um minuto antes da chegada da outra')]
    #[TestWith(['09:00', '10:00'], 'dentro da outra')]
    #[TestWith(['06:00', '20:00'], 'em volta da outra')]
    #[TestWith(['08:00', '14:00'], 'no mesmo horário')]
    public function test_overlapping_times_are_rejected(string $departure, string $arrival): void
    {
        $this->chocoFest();

        $this->post('/trips', $this->validData(['departure_time' => $departure, 'arrival_time' => $arrival]))
            ->assertSessionHasErrors(['vehicle_id', 'driver_id']);
    }

    #[TestWith(['06:00', '08:00'], 'chega no minuto da saída da outra')]
    #[TestWith(['14:00', '16:00'], 'sai no minuto da chegada da outra')]
    public function test_a_trip_can_start_when_the_other_ends(string $departure, string $arrival): void
    {
        $this->chocoFest();

        $this->post('/trips', $this->validData(['departure_time' => $departure, 'arrival_time' => $arrival]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('trips', 2);
    }

    public function test_leaving_earlier_checks_the_vehicle_and_the_driver_again(): void
    {
        $this->chocoFest(['departure_at' => '2027-03-30 06:00', 'arrival_at' => '2027-03-30 07:30']);
        $trip = $this->chocoFest();

        $this->put("/trips/{$trip->id}", $this->validData(['departure_time' => '07:00']))->assertSessionHasErrors(['vehicle_id', 'driver_id']);
        $this->put("/trips/{$trip->id}", $this->validData(['departure_time' => '07:30']))->assertSessionHasNoErrors();
    }

    public function test_other_vehicle_and_driver_can_travel_at_the_same_time(): void
    {
        $this->chocoFest(['vehicle_id' => Vehicle::factory(), 'driver_id' => Driver::factory()]);

        $this->post('/trips', $this->validData())->assertSessionHasNoErrors();
    }

    public function test_only_a_canceled_trip_frees_the_vehicle_and_the_driver(): void
    {
        $trip = $this->chocoFest(['status' => TripStatus::Completed]);

        $this->post('/trips', $this->validData())->assertSessionHasErrors(['vehicle_id', 'driver_id']);

        $trip->update(['status' => TripStatus::Canceled]);

        $this->post('/trips', $this->validData())->assertSessionHasNoErrors();
    }

    public function test_canceled_trip_is_saved_at_a_busy_time_but_cannot_be_reopened(): void
    {
        $this->chocoFest();

        $this->post('/trips', $this->validData(['status' => 'canceled']))->assertSessionHasNoErrors();

        $canceled = Trip::firstWhere('status', TripStatus::Canceled);

        $this->put("/trips/{$canceled->id}", $this->validData(['status' => 'in_progress']))
            ->assertSessionHasErrors(['vehicle_id', 'driver_id']);

        $this->assertSame(TripStatus::Canceled, $canceled->refresh()->status);
    }

    public function test_trip_does_not_conflict_with_itself(): void
    {
        $trip = $this->chocoFest();

        $this->put("/trips/{$trip->id}", $this->validData(['departure_time' => '09:00', 'arrival_time' => '15:00']))
            ->assertSessionHasNoErrors();

        $this->assertSame('09:00', $trip->refresh()->departure_at->format('H:i'));
    }

    public function test_old_conflict_does_not_block_other_changes(): void
    {
        $this->travelTo('2027-03-31');
        $this->chocoFest();
        $old = $this->chocoFest(['name' => 'Beto Carrero']);

        $this->put("/trips/{$old->id}", $this->validData(['name' => 'Praia', 'status' => 'completed']))->assertSessionHasNoErrors();

        $this->assertSame('Praia', $old->refresh()->name);
        $this->assertSame(TripStatus::Completed, $old->status);

        // Com o horário mudado, os dois são conferidos de novo.
        $this->put("/trips/{$old->id}", $this->validData(['status' => 'completed', 'arrival_time' => '15:00']))->assertSessionHasErrors(['vehicle_id', 'driver_id']);

        // Com só o motorista trocado, o veículo não é conferido.
        $this->put("/trips/{$old->id}", $this->validData(['status' => 'completed', 'driver_id' => Driver::factory()->create()->id]))->assertSessionHasNoErrors();
    }

    public function test_driver_without_a_license_is_rejected(): void
    {
        $driver = Driver::factory()->withoutLicense()->create();

        $this->post('/trips', $this->validData(['driver_id' => $driver->id]))
            ->assertSessionHasErrors(['driver_id' => 'Este motorista não tem CNH cadastrada.']);

        $this->assertDatabaseEmpty('trips');
    }

    public function test_license_must_be_valid_until_the_arrival_day(): void
    {
        $this->travelTo('2027-03-01');

        $overnight = $this->validData(['departure_time' => '22:00', 'arrival_date' => '2027-03-31', 'arrival_time' => '23:30']);

        $this->driver->update(['license_expires_at' => '2027-03-30']);
        $this->post('/trips', $overnight)
            ->assertSessionHasErrors(['driver_id' => 'A CNH deste motorista vence em 30/03/2027, antes do fim da viagem.']);

        $this->driver->update(['license_expires_at' => '2027-03-31']);
        $this->post('/trips', $overnight)->assertSessionHasNoErrors();
    }

    #[TestWith(['2027-03-28', 'vence'], 'no dia do vencimento')]
    #[TestWith(['2027-03-29', 'venceu'], 'no dia seguinte')]
    public function test_message_says_whether_the_license_has_already_expired(string $today, string $verb): void
    {
        $this->travelTo($today);
        $this->driver->update(['license_expires_at' => '2027-03-28']);

        $this->post('/trips', $this->validData())
            ->assertSessionHasErrors(['driver_id' => "A CNH deste motorista {$verb} em 28/03/2027, antes do fim da viagem."]);
    }

    public function test_busy_driver_without_a_license_shows_the_license_problem(): void
    {
        $this->chocoFest(['driver_id' => Driver::factory()->withoutLicense()->create()]);

        $this->post('/trips', $this->validData(['driver_id' => Trip::sole()->driver_id]))
            ->assertSessionHasErrors(['driver_id' => 'Este motorista não tem CNH cadastrada.']);
    }

    public function test_old_trip_can_be_completed_or_canceled_after_the_driver_lost_the_license(): void
    {
        $this->travelTo('2027-03-31');
        $trip = $this->chocoFest();
        $this->driver->update(['license_number' => null, 'license_category' => null, 'license_expires_at' => null]);

        $this->put("/trips/{$trip->id}", $this->validData(['status' => 'completed']))->assertSessionHasNoErrors();
        $this->put("/trips/{$trip->id}", $this->validData(['status' => 'canceled']))->assertSessionHasNoErrors();

        // Cancelada, ela não prendia ninguém, então volta a ser conferida.
        $this->put("/trips/{$trip->id}", $this->validData(['status' => 'completed']))->assertSessionHasErrors('driver_id');
    }

    #[TestWith(['2027-03-31 10:00', '16:00'])]
    #[TestWith(['2027-03-30 13:00', '12:30'])]
    public function test_time_of_a_trip_that_arrived_is_corrected_even_if_the_vehicle_and_the_driver_changed(string $now, string $arrival): void
    {
        $trip = $this->chocoFest();
        Contract::factory()->count(3)->for($trip)->create();

        $this->travelTo($now);
        $this->vehicle->update(['capacity' => 2]);
        $this->driver->update(['license_category' => LicenseCategory::B, 'license_expires_at' => '2027-03-29']);

        $this->put("/trips/{$trip->id}", $this->validData(['arrival_time' => $arrival, 'status' => 'completed']))->assertSessionHasNoErrors();
        $trip->refresh()->update(['status' => TripStatus::InProgress]);

        // Quem não fez a viagem é conferido, e a CNH de quem fez também, se o veículo for outro.
        $this->put("/trips/{$trip->id}", $this->validData(['driver_id' => Driver::factory()->withoutLicense()->create()->id]))->assertSessionHasErrors('driver_id');
        $this->put("/trips/{$trip->id}", $this->validData(['vehicle_id' => Vehicle::factory()->create(['capacity' => 2])->id]))->assertSessionHasErrors('vehicle_id');
        $this->put("/trips/{$trip->id}", $this->validData(['vehicle_id' => Vehicle::factory()->create(['capacity' => 46])->id]))->assertSessionHasErrors('driver_id');

        // E a viagem que ainda vai acontecer também.
        $this->put("/trips/{$trip->id}", $this->validData(['departure_date' => '2027-04-05', 'arrival_date' => '2027-04-05']))->assertSessionHasErrors(['vehicle_id', 'driver_id']);
    }

    #[TestWith(['B'])]
    #[TestWith(['C'])]
    #[TestWith(['AB'])]
    #[TestWith(['AC'])]
    public function test_more_than_8_passengers_require_a_bus_license(string $category): void
    {
        $this->driver->update(['license_category' => $category]);

        $this->vehicle->update(['capacity' => 9]);
        $this->post('/trips', $this->validData())
            ->assertSessionHasErrors(['driver_id' => "Este veículo leva 9 passageiros e exige CNH D ou E. A deste motorista é {$category}."])
            ->assertSessionDoesntHaveErrors('vehicle_id');

        $this->vehicle->update(['capacity' => 8]);
        $this->post('/trips', $this->validData())->assertSessionHasNoErrors();
    }

    #[TestWith(['D'])]
    #[TestWith(['E'])]
    #[TestWith(['AD'])]
    #[TestWith(['AE'])]
    public function test_bus_license_serves_any_vehicle(string $category): void
    {
        $this->driver->update(['license_category' => $category]);

        foreach ([8, 9] as $capacity) {
            $this->vehicle->update(['capacity' => $capacity]);
            $this->post('/trips', $this->validData(['departure_date' => "2027-04-0{$capacity}", 'arrival_date' => "2027-04-0{$capacity}"]))->assertSessionHasNoErrors();
        }
    }

    #[TestWith([8])]
    #[TestWith([9])]
    public function test_motorcycle_license_never_serves(int $capacity): void
    {
        $this->driver->update(['license_category' => LicenseCategory::A]);
        $this->vehicle->update(['capacity' => $capacity]);

        $this->post('/trips', $this->validData())->assertSessionHasErrors(['driver_id' => 'A CNH deste motorista é só para moto.']);
    }

    public function test_changing_only_the_vehicle_checks_the_license_again(): void
    {
        $this->driver->update(['license_category' => LicenseCategory::B]);
        $this->vehicle->update(['capacity' => 8]);
        $trip = $this->chocoFest();

        $this->put("/trips/{$trip->id}", $this->validData(['vehicle_id' => Vehicle::factory()->create(['capacity' => 46])->id]))
            ->assertSessionHasErrors(['driver_id' => 'Este veículo leva 46 passageiros e exige CNH D ou E. A deste motorista é B.']);

        $this->put("/trips/{$trip->id}", $this->validData(['vehicle_id' => Vehicle::factory()->create(['capacity' => 7])->id]))
            ->assertSessionHasNoErrors();
    }

    public function test_old_trip_with_the_wrong_license_can_still_be_corrected(): void
    {
        $this->driver->update(['license_category' => LicenseCategory::B]);
        $trip = $this->chocoFest();

        $this->put("/trips/{$trip->id}", $this->validData(['name' => 'Praia']))->assertSessionHasNoErrors();
        $this->put("/trips/{$trip->id}", $this->validData(['arrival_time' => '15:00']))->assertSessionHasErrors('driver_id');
        $this->put("/trips/{$trip->id}", $this->validData(['status' => 'canceled']))->assertSessionHasNoErrors();
        $this->put("/trips/{$trip->id}", $this->validData())->assertSessionHasErrors('driver_id');
    }

    public function test_unknown_vehicle_shows_only_its_own_error(): void
    {
        $this->driver->update(['license_category' => LicenseCategory::B]);

        $this->post('/trips', $this->validData(['vehicle_id' => 999999]))
            ->assertSessionHasErrors('vehicle_id')
            ->assertSessionDoesntHaveErrors('driver_id');

        // O que não depende do veículo continua aparecendo.
        $this->driver->update(['license_category' => LicenseCategory::A]);
        $this->post('/trips', $this->validData(['vehicle_id' => 999999]))->assertSessionHasErrors(['vehicle_id', 'driver_id']);
    }

    public function test_everyone_who_already_bought_must_fit_in_the_new_vehicle(): void
    {
        $trip = $this->chocoFest();
        Contract::factory()->count(3)->for($trip)->create();
        Contract::factory()->for($trip)->create(['status' => ContractStatus::Canceled]);

        $this->put("/trips/{$trip->id}", $this->validData(['vehicle_id' => Vehicle::factory()->create(['capacity' => 2])->id]))
            ->assertSessionHasErrors(['vehicle_id' => 'Este veículo tem menos lugares do que os 3 já vendidos nesta viagem.']);

        $this->put("/trips/{$trip->id}", $this->validData(['vehicle_id' => Vehicle::factory()->create(['capacity' => 3])->id, 'confirmed' => '1']))
            ->assertSessionHasNoErrors();
    }

    public function test_canceled_trip_is_reopened_only_if_everyone_fits_in_the_vehicle(): void
    {
        $trip = $this->chocoFest(['status' => TripStatus::Canceled]);
        Contract::factory()->count(3)->for($trip)->create();

        $this->vehicle->update(['capacity' => 2]);
        $this->put("/trips/{$trip->id}", $this->validData())->assertSessionHasErrors('vehicle_id');

        $this->vehicle->update(['capacity' => 3]);
        $this->put("/trips/{$trip->id}", $this->validData(['confirmed' => '1']))->assertSessionHasNoErrors();
    }

    public function test_invalid_times_show_only_their_own_error(): void
    {
        $this->chocoFest();

        $this->post('/trips', $this->validData(['arrival_time' => '07:00']))
            ->assertSessionHasErrors('arrival_time')
            ->assertSessionDoesntHaveErrors(['vehicle_id', 'driver_id']);
    }

    /**
     * Viagem de 30/03/2027, das 08:00 às 14:00, com o veículo e o motorista do teste.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function chocoFest(array $overrides = []): Trip
    {
        return Trip::factory()->create([
            'name' => 'ChocoFest',
            'departure_at' => '2027-03-30 08:00',
            'arrival_at' => '2027-03-30 14:00',
            'vehicle_id' => $this->vehicle->id,
            'driver_id' => $this->driver->id,
            ...$overrides,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'status' => 'in_progress',
            'name' => 'Beto Carrero',
            'rule' => 'tourism',
            'departure_date' => '2027-03-30',
            'departure_time' => '08:00',
            'origin' => 'Pelotas',
            'destination' => 'Balneário Camboriú',
            'ticket_price' => 'R$ 250,00',
            'arrival_date' => '2027-03-30',
            'arrival_time' => '14:00',
            'vehicle_id' => $this->vehicle->id,
            'driver_id' => $this->driver->id,
            ...$overrides,
        ];
    }
}
