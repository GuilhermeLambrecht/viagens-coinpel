<?php

namespace Tests\Feature\Trips;

use App\Enums\TripStatus;
use App\Models\Driver;
use App\Models\Package;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DeleteTripTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_list_offers_to_delete_with_a_confirmation(): void
    {
        Trip::factory()->create();

        $this->get('/trips')->assertSeeInOrder(['Editar viagem', 'Deletar viagem', 'Esta ação não pode ser desfeita.']);
    }

    public function test_confirmation_tells_apart_trips_with_the_same_name(): void
    {
        $trip = Trip::factory()->make(['name' => 'ChocoFest', 'destination' => 'Gramado', 'departure_at' => '2026-12-28 08:00']);

        $this->assertSame('ChocoFest (para Gramado, em 28/12/2026)', $trip->description());

        $trip->save();

        $this->get('/trips')->assertSee('ChocoFest (para Gramado, em ');
    }

    public function test_trip_is_deleted_and_the_vehicle_and_driver_stay(): void
    {
        $trip = Trip::factory()->create();

        $this->delete("/trips/{$trip->id}?rule=tourism")
            ->assertRedirect('/trips?rule=tourism')
            ->assertSessionHas('success', 'Viagem deletada.');

        $this->assertModelMissing($trip);
        $this->assertModelExists($trip->vehicle);
        $this->assertModelExists($trip->driver);
    }

    public function test_trip_with_packages_is_only_deleted_after_them(): void
    {
        $trip = Trip::factory()->has(Package::factory())->create(['name' => 'ChocoFest']);

        $this->followingRedirects()->delete("/trips/{$trip->id}")
            ->assertSee('A viagem ChocoFest tem pacotes cadastrados e não pode ser deletada.')
            ->assertDontSee('Viagem deletada.');

        $this->assertModelExists($trip);

        $trip->packages()->delete();

        $this->delete("/trips/{$trip->id}")->assertSessionHas('success', 'Viagem deletada.');
        $this->assertModelMissing($trip);
    }

    #[TestWith([TripStatus::InProgress])]
    #[TestWith([TripStatus::Completed])]
    #[TestWith([TripStatus::Canceled])]
    public function test_vehicle_with_trips_is_not_deleted(TripStatus $status): void
    {
        $vehicle = Vehicle::factory()->has(Trip::factory()->state(['status' => $status]))->create(['prefix' => 202]);

        $this->followingRedirects()->delete("/vehicles/{$vehicle->id}")
            ->assertSee('O veículo 202 tem viagens cadastradas e não pode ser deletado.')
            ->assertDontSee('Veículo deletado.');

        $this->assertModelExists($vehicle);
    }

    public function test_driver_with_trips_is_not_deleted(): void
    {
        $driver = Driver::factory()->has(Trip::factory())->create(['name' => 'Carlos Vinícius']);

        $this->followingRedirects()->delete("/drivers/{$driver->id}")
            ->assertSee('Carlos Vinícius tem viagens cadastradas e não pode ser deletado.')
            ->assertDontSee('Motorista deletado.');

        $this->assertModelExists($driver);
    }

    public function test_vehicle_and_driver_can_be_deleted_after_their_trip(): void
    {
        $trip = Trip::factory()->create();
        $trip->delete();

        $this->delete("/vehicles/{$trip->vehicle_id}")->assertSessionHas('success');
        $this->delete("/drivers/{$trip->driver_id}")->assertSessionHas('success');

        $this->assertDatabaseEmpty('vehicles');
        $this->assertDatabaseEmpty('drivers');
    }

    public function test_visitors_cannot_delete(): void
    {
        $trip = Trip::factory()->create();
        $this->post('/logout');

        $this->delete("/trips/{$trip->id}")->assertRedirect('/login');

        $this->assertModelExists($trip);
    }
}
