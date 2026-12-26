<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\TripStatus;
use App\Enums\VehicleType;
use App\Models\Contract;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\TripCost;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class StatisticsTest extends TestCase
{
    use RefreshDatabase;

    private Vehicle $vehicle;

    private Driver $driver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 12:00');
        $this->actingAs(User::factory()->create());

        $this->vehicle = Vehicle::factory()->create(['prefix' => 202, 'type' => VehicleType::Coach]);
        $this->driver = Driver::factory()->create(['name' => 'Carlos Vinícius']);
    }

    public function test_cards_show_the_trips_of_the_year_by_status(): void
    {
        $this->trip('2026-03-10 08:00', TripStatus::Completed);
        $this->trip('2026-04-10 08:00', TripStatus::Completed);
        $this->trip('2026-12-28 08:00');
        $this->trip('2026-12-29 08:00', TripStatus::Canceled);

        $this->get('/statistics')->assertOk()->assertSeeTextInOrder([
            'Viagens em 2026', '4',
            'Concluídas', '2', '50%',
            'Em andamento', '1', '25%',
            'Canceladas', '1', '25%',
            'Viagens por mês',
        ]);
    }

    public function test_percentages_always_add_up_to_100(): void
    {
        $this->trip('2026-03-10 08:00', TripStatus::Completed);
        $this->trip('2026-12-28 08:00');
        $this->trip('2026-12-29 08:00', TripStatus::Canceled);
        $this->assertSame(100, $this->get('/statistics')->viewData('percentages')->sum());

        // 3 de 7, 2 de 7 e 2 de 7: 42,9%, 28,6% e 28,6%.
        $this->trip('2026-04-10 08:00', TripStatus::Completed);
        $this->trip('2026-05-10 08:00', TripStatus::Completed);
        $this->trip('2026-12-30 08:00');
        $this->trip('2026-12-31 08:00', TripStatus::Canceled);

        $this->get('/statistics')->assertSeeTextInOrder(['Concluídas', '3', '43%', 'Em andamento', '2', 'Canceladas', '2'])
            ->assertViewHas('percentages', fn ($percentages) => $percentages->sum() === 100 && $percentages->min() === 28);
    }

    public function test_months_count_the_departures_without_the_canceled_trips(): void
    {
        $this->trip('2026-01-01 00:00');
        $this->trip('2026-10-10 08:00');
        $this->trip('2026-10-20 08:00');
        $this->trip('2026-11-20 08:00', TripStatus::Canceled);
        $this->trip('2026-12-31 23:59');

        $this->get('/statistics')
            ->assertViewHas('months', fn ($months) => $months->all() === [
                1 => 1, 2 => 0, 3 => 0, 4 => 0, 5 => 0, 6 => 0, 7 => 0, 8 => 0, 9 => 0, 10 => 2, 11 => 0, 12 => 1,
            ])
            ->assertSeeInOrder(['Viagens por mês', 'Sem contar as canceladas', 'Janeiro: 1', 'Fevereiro: 0', 'Março: 0', 'Outubro: 2', 'Novembro: 0', 'Dezembro: 1']);
    }

    public function test_highest_month_has_the_highest_bar(): void
    {
        $this->trip('2026-09-10 08:00');
        $this->trip('2026-10-10 08:00');
        $this->trip('2026-10-20 08:00');

        $this->get('/statistics')->assertSeeInOrder([
            'Agosto: 0', 'height: 0%', 'Setembro: 1', 'height: 42.5%', 'Outubro: 2', 'height: 85%',
        ], false);
    }

    public function test_rankings_go_from_most_to_least_used(): void
    {
        $van = Vehicle::factory()->create(['prefix' => 115, 'type' => VehicleType::Van]);
        $amanda = Driver::factory()->create(['name' => 'Amanda Ribeiro']);

        $this->trip('2026-05-10 08:00');
        $this->trip('2026-06-10 08:00', vehicle: $van, driver: $amanda);
        $this->trip('2026-07-10 08:00', vehicle: $van, driver: $amanda);

        $this->get('/statistics')->assertSeeTextInOrder([
            'Veículos mais usados', '115 - Van', '2 viagens', '202 - Ônibus', '1 viagem',
            'Motoristas com mais viagens', 'Amanda Ribeiro', '2 viagens', 'Carlos Vinícius', '1 viagem',
        ]);
    }

    public function test_rankings_ignore_canceled_trips_and_other_years(): void
    {
        $this->trip('2026-05-10 08:00');
        $this->trip('2026-05-11 08:00', TripStatus::Canceled);
        $this->trip('2025-05-10 08:00');
        $this->trip('2026-05-12 08:00', TripStatus::Canceled, Vehicle::factory()->create(), Driver::factory()->create());

        $response = $this->get('/statistics');

        $this->assertSame([202 => 1], $response->viewData('vehicles')->pluck('trips_count', 'prefix')->all());
        $this->assertSame(['Carlos Vinícius' => 1], $response->viewData('drivers')->pluck('trips_count', 'name')->all());
    }

    public function test_rankings_show_five_and_break_ties_by_prefix_and_name(): void
    {
        foreach ([[7, 'Fábio'], [3, 'bruno'], [5, 'Daniel'], [4, 'Caio'], [6, 'Eduardo'], [2, 'Álvaro']] as [$prefix, $name]) {
            $this->trip('2026-05-10 08:00', vehicle: Vehicle::factory()->create(['prefix' => $prefix]), driver: Driver::factory()->create(['name' => $name]));
        }

        $response = $this->get('/statistics');

        $this->assertSame([2, 3, 4, 5, 6], $response->viewData('vehicles')->pluck('prefix')->all());
        $this->assertSame(['Álvaro', 'bruno', 'Caio', 'Daniel', 'Eduardo'], $response->viewData('drivers')->pluck('name')->all());
    }

    public function test_year_filter_changes_the_whole_page(): void
    {
        $this->trip('2025-12-31 23:59', TripStatus::Completed);
        $this->trip('2026-01-01 00:00');
        $this->trip('2027-02-10 08:00');
        $this->trip('2027-02-11 08:00');

        $this->get('/statistics?year=2027')->assertOk()
            ->assertSeeTextInOrder(['Viagens em 2027', '2'])
            ->assertSeeInOrder(['Janeiro: 0', 'Fevereiro: 2', '202 - Ônibus', '2 viagens', 'Carlos Vinícius', '2 viagens']);

        $this->get('/statistics?year=2025')->assertSeeInOrder(['Viagens em 2025', 'Janeiro: 0', 'Dezembro: 1', '1 viagem']);
    }

    public function test_filter_lists_the_years_with_trips_and_the_current_one(): void
    {
        $this->trip('2024-05-10 08:00');
        $this->trip('2024-06-10 08:00', TripStatus::Canceled);
        $this->trip('2026-05-10 08:00');
        $this->trip('2027-05-10 08:00');

        $this->get('/statistics')
            ->assertViewHas('years', [2027, 2026, 2024])
            ->assertSeeInOrder(['<option value="2027"', '<option value="2026"', '<option value="2024"'], false)
            ->assertSee('<option value="2026" selected>2026</option>', false);
    }

    public function test_money_goes_to_the_month_in_which_the_trip_departs(): void
    {
        $this->travelTo('2026-10-01 12:00');
        $this->money($this->trip('2026-10-31 23:59'), paid: 500, spent: 120.5);
        $this->money($this->trip('2026-10-10 08:00', TripStatus::Completed), paid: 40, spent: 0);
        $this->money($this->trip('2026-11-01 00:00'), paid: 0, spent: 75);
        $this->money($this->trip('2026-12-20 08:00', TripStatus::Canceled), paid: 300, spent: 60);
        $this->money($this->trip('2025-10-10 08:00'), paid: 9000, spent: 1000);

        $this->travelTo('2026-12-23 12:00');

        $this->get('/statistics')->assertOk()->assertSeeTextInOrder([
            'Recebido', 'R$ 540,00', 'Falta receber', 'R$ 0,00', 'Custos', 'R$ 255,50', 'Lucro', 'R$ 284,50',
            'Lucro por mês', 'No mês em que a viagem sai, com o dinheiro das canceladas', 'Mês', 'Recebido', 'Custos', 'Lucro',
            'Setembro', 'R$ 0,00', 'R$ 0,00', 'R$ 0,00',
            'Outubro', 'R$ 540,00', 'R$ 120,50', 'R$ 419,50',
            'Novembro', 'R$ 0,00', 'R$ 75,00', '-R$ 75,00',
            'Dezembro', 'R$ 0,00', 'R$ 60,00', '-R$ 60,00',
            'Veículos mais usados',
        ]);

        $this->get('/statistics?year=2025')->assertSeeTextInOrder(['Recebido', 'R$ 9.000,00', 'Custos', 'R$ 1.000,00', 'Lucro', 'R$ 8.000,00', 'Outubro', 'R$ 9.000,00', 'Novembro', 'R$ 0,00']);
    }

    public function test_month_without_money_is_faded(): void
    {
        $this->money($this->trip('2026-10-10 08:00'), paid: 40, spent: 0);
        $this->money($this->trip('2026-11-10 08:00'), paid: 0, spent: 40);

        preg_match_all('#<tr class="([^"]*)">\s*<th scope="row"#', $this->get('/statistics')->getContent(), $rows);

        $this->assertSame([9, 10], array_keys(array_filter($rows[1], fn (string $class) => ! str_contains($class, 'text-placeholder'))));
    }

    public function test_page_opens_without_any_trip(): void
    {
        $this->get('/statistics')->assertOk()
            ->assertSeeTextInOrder(['Viagens em 2026', '0', 'Dezembro: 0', 'Veículos mais usados', 'Nenhuma viagem.', 'Motoristas com mais viagens', 'Nenhuma viagem.'])
            ->assertDontSeeText('%');
    }

    #[TestWith(['year=abc'])]
    #[TestWith(['year=2020'], 'ano sem viagem')]
    #[TestWith(['year=99999999999999999999'], 'maior que o inteiro do banco')]
    #[TestWith(['year[]=2026'])]
    public function test_invalid_year_goes_back_to_the_current_one(string $query): void
    {
        $this->get("/statistics?{$query}")->assertRedirect('/statistics');
    }

    public function test_number_of_queries_does_not_grow_with_the_records(): void
    {
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/statistics')->assertOk();

            return count(DB::getQueryLog());
        };

        $this->trip('2026-05-10 08:00');
        $before = $count();
        Trip::factory()->count(4)->create(['departure_at' => '2026-06-10 08:00', 'arrival_at' => '2026-06-10 12:00']);

        $this->assertSame($before, $count());
    }

    private function money(Trip $trip, float $paid, float $spent): void
    {
        if ($paid > 0) {
            Contract::factory()->for($trip)->create(['price' => $paid, 'status' => ContractStatus::Paid]);
        }

        if ($spent > 0) {
            TripCost::factory()->for($trip)->create(['amount' => $spent]);
        }
    }

    private function trip(string $departure, TripStatus $status = TripStatus::InProgress, ?Vehicle $vehicle = null, ?Driver $driver = null): Trip
    {
        return Trip::factory()
            ->for($vehicle ?? $this->vehicle)
            ->for($driver ?? $this->driver)
            ->create(['departure_at' => $departure, 'arrival_at' => Carbon::parse($departure)->addHours(4), 'status' => $status]);
    }
}
