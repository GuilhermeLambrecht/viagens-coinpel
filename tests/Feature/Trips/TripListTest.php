<?php

namespace Tests\Feature\Trips;

use App\Enums\TripRule;
use App\Enums\TripStatus;
use App\Enums\VehicleType;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TripListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_list_has_the_figma_columns(): void
    {
        Trip::factory()
            ->for(Vehicle::factory()->create(['prefix' => 202, 'type' => VehicleType::Coach]))
            ->for(Driver::factory()->create(['name' => 'Carlos Vinícius']))
            ->create(['name' => 'ChocoFest', 'destination' => 'Gramado', 'departure_at' => '2027-03-30 15:00', 'arrival_at' => '2027-03-30 21:00']);

        $this->get('/trips')->assertOk()
            ->assertSeeInOrder(['Status', 'Nome', 'Data', 'Horário', 'Rota', 'Veículo', 'Regra', 'Motorista'])
            ->assertSeeInOrder(['Em andamento', 'ChocoFest', '30/03/2027', '15:00', 'Pelotas', 'Gramado', '202 - Ônibus', 'Turismo', 'Carlos', 'Editar viagem']);
    }

    public function test_most_recent_trips_come_first(): void
    {
        Trip::factory()->create(['name' => 'Antiga', 'departure_at' => '2026-01-10 08:00']);
        Trip::factory()->create(['name' => 'Futura', 'departure_at' => '2027-05-10 08:00']);
        Trip::factory()->create(['name' => 'Atual', 'departure_at' => '2026-12-22 08:00']);

        $this->get('/trips')->assertSeeInOrder(['Futura', 'Atual', 'Antiga']);
    }

    #[TestWith(['chocofest'])]
    #[TestWith(['sao lourenco'])]
    #[TestWith(['gramado'])]
    #[TestWith(['9202'])]
    #[TestWith(['vinicius'])]
    public function test_search_finds_by_name_origin_destination_vehicle_or_driver(string $search): void
    {
        Trip::factory()
            ->for(Vehicle::factory()->create(['prefix' => 9202]))
            ->for(Driver::factory()->create(['name' => 'Carlos Vinícius']))
            ->create(['name' => 'ChocoFest', 'origin' => 'São Lourenço', 'destination' => 'Gramado']);
        Trip::factory()
            ->for(Vehicle::factory()->create(['prefix' => 15]))
            ->for(Driver::factory()->create(['name' => 'Ana']))
            ->create(['name' => 'Prova', 'destination' => 'Rio Grande']);

        $this->get('/trips?'.http_build_query(['search' => $search]))->assertSee('ChocoFest')->assertDontSee('Prova');
    }

    public function test_list_is_filtered_by_status_and_rule(): void
    {
        Trip::factory()->create(['name' => 'Primeira', 'rule' => TripRule::College]);
        Trip::factory()->create(['name' => 'Segunda', 'rule' => TripRule::Tourism]);
        Trip::factory()->create(['name' => 'Terceira', 'rule' => TripRule::Tourism, 'status' => TripStatus::Canceled]);

        $this->get('/trips?rule=tourism')->assertDontSee('Primeira')->assertSee('Segunda')->assertSee('Terceira');
        $this->get('/trips?rule=tourism&status=canceled')->assertDontSee('Segunda')->assertSee('Terceira');
        $this->get('/trips?status=perdida')->assertRedirect('/trips');
    }

    public function test_list_does_not_run_one_query_per_trip(): void
    {
        Trip::factory()->count(5)->create();

        DB::enableQueryLog();
        $this->get('/trips')->assertOk();

        $this->assertLessThanOrEqual(6, count(DB::getQueryLog()));
    }

    public function test_empty_list_shows_a_message(): void
    {
        $this->get('/trips')->assertSee('Nenhuma viagem encontrada.');
    }
}
