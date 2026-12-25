<?php

namespace Tests\Feature\Vehicles;

use App\Enums\Amenity;
use App\Enums\LicenseCategory;
use App\Enums\SeatType;
use App\Enums\TripStatus;
use App\Enums\VehicleType;
use App\Models\Contract;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class VehicleFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_drawer_has_the_figma_fields_and_amenities(): void
    {
        $this->get('/vehicles/create')->assertOk()->assertSeeInOrder([
            'role="dialog"',
            'Nome de identificação:', 'Placa:', 'Modelo:', 'Chassi:', 'Capacidade:', 'Tipo de ônibus:', 'Bancada:', 'Ano:',
            'Internet', 'WC', 'Tomada', 'Ar Condicionado', 'Geladeira', 'Calefação', 'Vídeo',
            'Finalizar cadastro', 'Cancelar',
        ], false);
    }

    public function test_vehicle_is_created(): void
    {
        $this->post('/vehicles', $this->validData(['amenities' => ['internet', 'video']]))
            ->assertRedirect('/vehicles')
            ->assertSessionHas('success', 'Veículo cadastrado.');

        $vehicle = Vehicle::sole();

        $this->assertSame(202, $vehicle->prefix);
        $this->assertSame('Ônibus Trucado 125', $vehicle->name);
        $this->assertSame(VehicleType::Coach, $vehicle->type);
        $this->assertSame(SeatType::SemiSleeper, $vehicle->seat_type);
        $this->assertSame([Amenity::Internet, Amenity::Video], $vehicle->amenities->all());
    }

    public function test_all_fields_are_required_except_the_amenities(): void
    {
        $this->post('/vehicles')
            ->assertSessionHasErrors(['prefix', 'name', 'plate', 'model', 'chassis', 'capacity', 'type', 'seat_type', 'year'])
            ->assertSessionDoesntHaveErrors('amenities');
    }

    #[TestWith(['IVS-2622', 'IVS2622', 'IVS-2622'])]
    #[TestWith(['ivs2622', 'IVS2622', 'IVS-2622'])]
    #[TestWith(['ivs2c22', 'IVS2C22', 'IVS2C22'])]
    public function test_old_and_mercosul_plates_are_accepted(string $typed, string $saved, string $displayed): void
    {
        $this->post('/vehicles', $this->validData(['plate' => $typed]))->assertSessionHasNoErrors();

        $this->assertSame($saved, Vehicle::sole()->plate);
        $this->assertSame($displayed, Vehicle::sole()->formattedPlate());
    }

    #[TestWith(['1234567'])]
    #[TestWith(['IVS262'])]
    #[TestWith(['IVS26222'])]
    #[TestWith(['IVSC222'])]
    #[TestWith(['IV-22622'])]
    public function test_invalid_plates_are_rejected(string $plate): void
    {
        $this->post('/vehicles', $this->validData(['plate' => $plate]))
            ->assertSessionHasErrors(['plate' => 'Informe uma placa válida, como IVS-2622 ou IVS2C22.']);
    }

    public function test_plate_and_prefix_cannot_be_repeated(): void
    {
        Vehicle::factory()->create(['prefix' => 202, 'plate' => 'IVS2622']);

        $this->post('/vehicles', $this->validData(['plate' => 'ivs-2622']))->assertSessionHasErrors(['prefix', 'plate']);

        $this->assertDatabaseCount('vehicles', 1);
    }

    #[TestWith(['capacity', 0])]
    #[TestWith(['capacity', 101])]
    #[TestWith(['capacity', 'muitos'])]
    #[TestWith(['year', 1949])]
    #[TestWith(['prefix', 0])]
    #[TestWith(['type', 'aviao'])]
    #[TestWith(['seat_type', 'cama'])]
    public function test_values_out_of_range_are_rejected(string $field, mixed $value): void
    {
        $this->post('/vehicles', $this->validData([$field => $value]))->assertSessionHasErrors($field);
    }

    public function test_year_goes_up_to_the_next_one(): void
    {
        $this->post('/vehicles', $this->validData(['year' => now()->year + 2]))->assertSessionHasErrors('year');
        $this->post('/vehicles', $this->validData(['year' => now()->year + 1]))->assertSessionHasNoErrors();
    }

    public function test_unknown_amenity_is_rejected(): void
    {
        $this->post('/vehicles', $this->validData(['amenities' => ['piscina']]))->assertSessionHasErrors('amenities.0');
    }

    public function test_drawer_opens_with_the_vehicle_data(): void
    {
        $vehicle = Vehicle::factory()->create(['plate' => 'IVS2622', 'type' => VehicleType::Minibus, 'amenities' => [Amenity::Toilet]]);

        $response = $this->get("/vehicles/{$vehicle->id}/edit")->assertOk()
            ->assertSee('value="IVS-2622"', false)
            ->assertSee('Salvar alterações');

        $this->assertMatchesRegularExpression('/value="minibus"\s+selected/', $response->getContent());
        $this->assertMatchesRegularExpression('/value="toilet"[^>]*checked/', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/value="internet"[^>]*\schecked/', $response->getContent());
    }

    public function test_vehicle_is_updated_and_amenities_can_be_cleared(): void
    {
        $vehicle = Vehicle::factory()->create(['prefix' => 202, 'plate' => 'IVS2622', 'amenities' => [Amenity::Internet]]);

        $this->put("/vehicles/{$vehicle->id}?type=coach&page=2", $this->validData(['capacity' => 50]))
            ->assertRedirect('/vehicles?type=coach&page=2')
            ->assertSessionHas('success', 'Veículo atualizado.');

        $vehicle->refresh();

        $this->assertSame(50, $vehicle->capacity);
        $this->assertTrue($vehicle->amenities->isEmpty());
    }

    public function test_capacity_does_not_go_below_what_was_sold(): void
    {
        $vehicle = Vehicle::factory()->create(['capacity' => 45]);
        $this->sell(2, $vehicle);
        $fullest = $this->sell(3, $vehicle);

        $this->put("/vehicles/{$vehicle->id}", $this->validData(['capacity' => 2]))
            ->assertSessionHasErrors(['capacity' => "A viagem {$fullest->nameWithDate()} já tem 3 lugares vendidos."]);

        $this->put("/vehicles/{$vehicle->id}", $this->validData(['capacity' => 3]))->assertSessionHasNoErrors();
    }

    #[TestWith([['status' => TripStatus::Canceled]], 'cancelada')]
    #[TestWith([['departure_at' => '2026-01-10 08:00', 'arrival_at' => '2026-01-10 14:00']], 'já saiu')]
    public function test_capacity_only_considers_trips_that_will_still_happen(array $trip): void
    {
        $vehicle = Vehicle::factory()->create(['capacity' => 45]);
        $this->sell(3, $vehicle, $trip);

        $this->put("/vehicles/{$vehicle->id}", $this->validData(['capacity' => 2]))->assertSessionHasNoErrors();
    }

    public function test_vehicle_with_too_many_seats_sold_can_still_be_corrected(): void
    {
        $vehicle = Vehicle::factory()->create(['capacity' => 2]);
        $this->sell(3, $vehicle);

        $this->put("/vehicles/{$vehicle->id}", $this->validData(['capacity' => 2, 'name' => 'Van']))->assertSessionHasNoErrors();

        $this->assertSame('Van', $vehicle->refresh()->name);
    }

    public function test_capacity_does_not_go_above_what_the_driver_can_drive(): void
    {
        $vehicle = Vehicle::factory()->create(['capacity' => 7]);
        $trip = Trip::factory()->for($vehicle)->for(Driver::factory()->create(['license_category' => LicenseCategory::B]))->create();

        $this->put("/vehicles/{$vehicle->id}", $this->validData(['capacity' => 9]))
            ->assertSessionHasErrors(['capacity' => "O motorista da viagem {$trip->nameWithDate()} não tem CNH D ou E."]);

        $this->put("/vehicles/{$vehicle->id}", $this->validData(['capacity' => 8]))->assertSessionHasNoErrors();

        $trip->driver->update(['license_category' => LicenseCategory::D]);
        $this->put("/vehicles/{$vehicle->id}", $this->validData(['capacity' => 9]))->assertSessionHasNoErrors();
    }

    #[TestWith([['status' => TripStatus::Canceled]], 'cancelada')]
    #[TestWith([['departure_at' => '2026-01-10 08:00', 'arrival_at' => '2026-01-10 14:00']], 'já chegou')]
    public function test_capacity_goes_up_when_the_trip_no_longer_needs_the_driver(array $trip): void
    {
        $vehicle = Vehicle::factory()->create(['capacity' => 8]);
        Trip::factory()->for($vehicle)->for(Driver::factory()->create(['license_category' => LicenseCategory::B]))->create($trip);

        $this->put("/vehicles/{$vehicle->id}", $this->validData(['capacity' => 9]))->assertSessionHasNoErrors();
    }

    public function test_bus_with_the_wrong_driver_can_still_be_corrected(): void
    {
        $vehicle = Vehicle::factory()->create(['capacity' => 45]);
        Trip::factory()->for($vehicle)->for(Driver::factory()->create(['license_category' => LicenseCategory::B]))->create();

        $this->put("/vehicles/{$vehicle->id}", $this->validData(['capacity' => 46]))->assertSessionHasNoErrors();
    }

    public function test_amenities_cleared_before_an_error_stay_cleared(): void
    {
        $vehicle = Vehicle::factory()->create(['amenities' => [Amenity::Internet]]);

        $response = $this->from("/vehicles/{$vehicle->id}/edit")->followingRedirects()
            ->put("/vehicles/{$vehicle->id}", $this->validData(['plate' => 'errada']));

        $this->assertDoesNotMatchRegularExpression('/value="internet"[^>]*\schecked/', $response->getContent());
    }

    public function test_form_errors_do_not_mark_the_list_filters(): void
    {
        $response = $this->from('/vehicles/create')->followingRedirects()->post('/vehicles', $this->validData(['type' => '']));

        $this->assertSame(1, substr_count($response->getContent(), 'O campo tipo de ônibus é obrigatório.'));
    }

    /**
     * Cria uma viagem deste veículo com lugares vendidos.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function sell(int $seats, Vehicle $vehicle, array $attributes = []): Trip
    {
        return Trip::factory()->for($vehicle)->has(Contract::factory()->count($seats))->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'prefix' => 202,
            'name' => 'Ônibus Trucado 125',
            'plate' => 'IVS-2622',
            'model' => 'Marcopolo',
            'chassis' => 'Scania',
            'capacity' => 45,
            'type' => 'coach',
            'seat_type' => 'semi_sleeper',
            'year' => 2006,
            ...$overrides,
        ];
    }
}
