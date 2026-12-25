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

        // A ordem da lista depende do dia de hoje.
        $this->travelTo('2026-12-23 10:00');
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

    public function test_next_trips_come_first_and_then_the_most_recent_ones(): void
    {
        $this->tripFrom('2026-01-10 08:00', '2026-01-10 14:00', 'Antiga');
        $this->tripFrom('2027-05-10 08:00', '2027-05-10 14:00', 'Distante');
        $this->tripFrom('2026-12-22 08:00', '2026-12-22 14:00', 'Ontem');
        $this->tripFrom('2026-12-28 08:00', '2026-12-28 14:00', 'Próxima');
        $this->tripFrom('2026-12-22 20:00', '2026-12-23 12:00', 'Na estrada');
        $this->tripFrom('2026-12-24 08:00', '2026-12-24 14:00', 'Desmarcada')->update(['status' => TripStatus::Canceled]);

        $this->get('/trips')->assertSeeInOrder(['Na estrada', 'Próxima', 'Distante', 'Desmarcada', 'Ontem', 'Antiga']);
    }

    #[TestWith(['from=2026-12-28', ['Dia 28', 'Dia 29']])]
    #[TestWith(['until=2026-12-28', ['Dia 27', 'Dia 28']])]
    #[TestWith(['from=2026-12-28&until=2026-12-28', ['Dia 28']])]
    #[TestWith(['from=2026-12-28&until=2026-12-28&status=canceled', []])]
    public function test_list_is_filtered_by_the_day_of_departure(string $filters, array $expected): void
    {
        $names = ['Dia 27', 'Dia 28', 'Dia 29'];

        $this->tripFrom('2026-12-27 23:59', '2026-12-28 06:00', $names[0]);
        $this->tripFrom('2026-12-28 23:59', '2026-12-29 06:00', $names[1]);
        $this->tripFrom('2026-12-29 00:00', '2026-12-29 06:00', $names[2]);

        $page = $this->get("/trips?{$filters}")->assertOk()->assertSee('(filtro ligado)');

        foreach ($names as $name) {
            in_array($name, $expected) ? $page->assertSee($name) : $page->assertDontSee($name);
        }
    }

    public function test_period_that_ends_before_it_starts_is_explained(): void
    {
        // O navegador já avisa antes de enviar, mesmo com o painel fechado.
        $this->get('/trips')->assertSee(':min="from"', false)->assertSee('@invalid.capture="open || ', false);

        $this->get('/trips?from=2026-12-29&until=2026-12-28')->assertRedirect('/trips')
            ->assertSessionHas('error', 'A data "Até" é antes da data "De". A lista mostra tudo.');

        $this->get('/activities?from=2026-12-29&until=2026-12-28')->assertRedirect('/activities')
            ->assertSessionHas('error', 'A data "Até" é antes da data "De". A lista mostra tudo.');
    }

    #[TestWith(['from=28/12/2026'])]
    #[TestWith(['from=28/12/2026&until=2026-12-28'])]
    #[TestWith(['until=0026-12-28'])]
    #[TestWith(['until[]=2026-12-28'])]
    public function test_invalid_period_shows_the_whole_list_with_a_warning(string $filter): void
    {
        $this->get("/trips?{$filter}")->assertRedirect('/trips')->assertSessionHas('error', 'Busca ou filtro inválido. A lista mostra tudo.');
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
        Trip::factory()->count(8)->create();

        DB::enableQueryLog();
        $this->get('/trips')->assertOk();

        $this->assertLessThanOrEqual(7, count(DB::getQueryLog()));
    }

    public function test_empty_list_shows_a_message(): void
    {
        $this->get('/trips')->assertSee('Nenhuma viagem encontrada.');
    }

    private function tripFrom(string $departure, string $arrival, string $name): Trip
    {
        return Trip::factory()->create(['name' => $name, 'departure_at' => $departure, 'arrival_at' => $arrival]);
    }
}
