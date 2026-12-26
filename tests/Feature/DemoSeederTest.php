<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Contract;
use App\Models\Driver;
use App\Models\Package;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_fills_every_list_and_the_bell(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertDatabaseCount('clients', 6);
        $this->assertDatabaseCount('vehicles', 5);
        $this->assertDatabaseCount('drivers', 5);
        $this->assertDatabaseCount('trips', 19);
        $this->assertDatabaseCount('packages', 5);
        $this->assertDatabaseCount('contracts', 7);

        $this->actingAs(User::factory()->create())->get('/trips')
            ->assertOk()
            ->assertSeeInOrder(['Saem nas próximas 24 horas', 'Prova FURG', 'Pelotas para Rio Grande']);
    }

    public function test_the_first_administrator_sold_the_examples(): void
    {
        [$admin] = User::factory()->count(2)->create();

        $this->seed(DemoSeeder::class);

        $this->assertSame(7, $admin->sales()->count());
    }

    public function test_there_is_an_example_for_each_situation_of_the_money(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame([1, 2], [Contract::late()->count(), Contract::toRefund()->count()]);
    }

    public function test_every_example_is_accepted_by_the_forms(): void
    {
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::factory()->create());

        foreach (Client::all() as $client) {
            $this->put("/clients/{$client->id}", $client->toArray())->assertSessionHasNoErrors();
        }

        foreach (Vehicle::all() as $vehicle) {
            $this->put("/vehicles/{$vehicle->id}", $vehicle->toArray())->assertSessionHasNoErrors();
        }

        foreach (Driver::all() as $driver) {
            $this->put("/drivers/{$driver->id}", [
                ...$driver->toArray(),
                'birth_date' => $driver->birth_date->format('Y-m-d'),
                'has_license' => $driver->hasLicense() ? '1' : '0',
                'license_expiry' => $driver->license_expires_at?->format('m/y'),
            ])->assertSessionHasNoErrors();
        }

        foreach (Trip::all() as $trip) {
            $this->put("/trips/{$trip->id}", [
                ...$trip->toArray(),
                'departure_date' => $trip->departure_at->format('Y-m-d'),
                'departure_time' => $trip->departure_at->format('H:i'),
                'arrival_date' => $trip->arrival_at->format('Y-m-d'),
                'arrival_time' => $trip->arrival_at->format('H:i'),
            ])->assertSessionHasNoErrors();
        }

        foreach (Package::all() as $package) {
            $this->put("/packages/{$package->id}", Arr::except($package->toArray(), $package->contracts()->exists() ? ['trip_id', 'items'] : []))->assertSessionHasNoErrors();
        }

        foreach (Contract::all() as $contract) {
            $this->put("/contracts/{$contract->id}", $contract->toArray())->assertSessionHasNoErrors();
        }
    }

    public function test_it_changes_nothing_when_there_are_records(): void
    {
        Driver::factory()->create();

        $this->seed(DemoSeeder::class);

        $this->assertDatabaseCount('drivers', 1);
        $this->assertDatabaseEmpty('clients');
        $this->assertDatabaseEmpty('vehicles');
        $this->assertDatabaseEmpty('trips');
        $this->assertDatabaseEmpty('packages');
        $this->assertDatabaseEmpty('contracts');
    }
}
