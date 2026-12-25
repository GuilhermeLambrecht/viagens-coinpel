<?php

namespace Tests\Feature\Trips;

use App\Enums\TripRule;
use App\Enums\TripStatus;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TripFormTest extends TestCase
{
    use RefreshDatabase;

    private const HAS_NOT_LEFT = 'A viagem só pode ser concluída depois da saída.';

    private Vehicle $vehicle;

    private Driver $driver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');

        $this->vehicle = Vehicle::factory()->create(['prefix' => 202, 'chassis' => 'Scania', 'capacity' => 35]);
        $this->driver = Driver::factory()->create(['name' => 'Carlos Vinícius', 'registration_number' => '12548795']);

        $this->actingAs(User::factory()->create());
    }

    public function test_page_has_the_figma_fields_and_the_arrival(): void
    {
        $this->get('/trips/create')->assertOk()->assertSeeInOrder([
            'Voltar', 'Nova viagem', 'Em andamento',
            'Informações da viagem:', 'Nome da viagem:', 'Regra:', 'Data:', 'Horário de Saída:', 'Origem:', 'Destino:', 'Valor da passagem avulsa:',
            'Data de chegada:', 'Horário de chegada:',
            'Dados do veículo:', 'Veículo:', '202 - Scania', 'Número de passageiros:',
            'Motorista:', 'Nome:', 'Carlos Vinícius', 'Matrícula:',
            'Finalizar cadastro', 'Cancelar',
        ]);
    }

    public function test_license_of_each_driver_can_be_checked_before_saving(): void
    {
        $driver = fn (string $category, string $expiry) => Driver::factory()->create(['license_category' => $category, 'license_expires_at' => $expiry])->id;

        $licenses = [
            $driver('AD', '2029-08-31') => 'CNH AD, válida até 31/08/2029',
            $driver('D', '2026-12-23') => 'CNH D, válida até 23/12/2026',
            $driver('B', '2026-12-22') => 'CNH B, vencida em 22/12/2026',
            Driver::factory()->withoutLicense()->create()->id => 'Sem CNH cadastrada',
        ];

        $page = $this->get('/trips/create');

        foreach ($licenses as $driverId => $summary) {
            $page->assertSee(Str::between(Js::from([$driverId => $summary])->toHtml(), '{', "}'"), false);
        }
    }

    public function test_trip_is_created(): void
    {
        $this->post('/trips', $this->validData())
            ->assertRedirect('/trips')
            ->assertSessionHas('success', 'Viagem cadastrada.');

        $trip = Trip::sole();

        $this->assertSame('ChocoFest', $trip->name);
        $this->assertSame(TripStatus::InProgress, $trip->status);
        $this->assertSame(TripRule::Tourism, $trip->rule);
        $this->assertSame('2027-03-30 15:00', $trip->departure_at->format('Y-m-d H:i'));
        $this->assertSame('2027-03-31 02:30', $trip->arrival_at->format('Y-m-d H:i'));
        $this->assertSame('1250.50', $trip->ticket_price);
        $this->assertTrue($trip->vehicle->is($this->vehicle));
        $this->assertTrue($trip->driver->is($this->driver));
    }

    public function test_all_fields_are_required(): void
    {
        $this->post('/trips')->assertSessionHasErrors([
            'status', 'name', 'rule', 'departure_date', 'departure_time', 'origin', 'destination', 'ticket_price',
            'arrival_date', 'arrival_time', 'vehicle_id', 'driver_id',
        ]);
    }

    #[TestWith(['R$ 40,00', '40.00'])]
    #[TestWith(['R$ 1.250,5', '1250.50'])]
    #[TestWith(['1.250', '1250.00'])]
    #[TestWith(['40.50', '40.50'])]
    #[TestWith(['0', '0.00'])]
    public function test_ticket_price_is_read_in_the_brazilian_format(string $typed, string $saved): void
    {
        $this->post('/trips', $this->validData(['ticket_price' => $typed]))->assertSessionHasNoErrors();

        $this->assertSame($saved, Trip::sole()->ticket_price);
    }

    #[TestWith(['ticket_price', 'quarenta'])]
    #[TestWith(['ticket_price', '-10'])]
    #[TestWith(['ticket_price', 'R$ 100.000,00'])]
    #[TestWith(['ticket_price', 'R$ 10,999'])]
    #[TestWith(['status', 'perdida'])]
    #[TestWith(['rule', 'outra'])]
    #[TestWith(['departure_date', '2027-02-31'])]
    #[TestWith(['departure_time', '25:00'])]
    #[TestWith(['vehicle_id', '999999'])]
    #[TestWith(['driver_id', 'abc'])]
    public function test_invalid_values_are_rejected(string $field, string $value): void
    {
        $this->post('/trips', $this->validData([$field => $value]))->assertSessionHasErrors($field);

        $this->assertDatabaseEmpty('trips');
    }

    #[TestWith(['arrival_date', '31/03/2027'])]
    #[TestWith(['arrival_date', '2027-02-30'])]
    #[TestWith(['arrival_time', '25:00'])]
    #[TestWith(['driver_id', '999999'])]
    #[TestWith(['vehicle_id', ''])]
    public function test_invalid_value_does_not_change_a_saved_trip(string $field, string $value): void
    {
        $trip = Trip::factory()->create(['name' => 'Natal Luz']);

        $this->put("/trips/{$trip->id}", $this->validData([$field => $value]))->assertSessionHasErrors($field);

        $this->assertSame('Natal Luz', $trip->refresh()->name);
    }

    public function test_year_typed_with_two_digits_is_rejected(): void
    {
        $this->post('/trips', $this->validData(['departure_date' => '0027-03-30']))
            ->assertSessionHasErrors(['departure_date' => 'Informe uma data a partir do ano 2000.']);
    }

    #[TestWith(['departure_date'])]
    #[TestWith(['arrival_date'])]
    public function test_dates_more_than_five_years_ahead_are_rejected(string $field): void
    {
        $this->travelTo('2026-12-23 10:00');

        $this->post('/trips', $this->validData([$field => '2031-12-24']))
            ->assertSessionHasErrors([$field => 'Informe uma data de até 5 anos à frente.']);

        $this->assertDatabaseEmpty('trips');
    }

    public function test_trip_exactly_five_years_ahead_is_accepted(): void
    {
        $this->travelTo('2026-12-23 10:00');
        $this->driver->update(['license_expires_at' => '2031-12-31']);

        $this->post('/trips', $this->validData(['departure_date' => '2031-12-22', 'arrival_date' => '2031-12-23']))
            ->assertSessionHasNoErrors();
    }

    #[TestWith(['2027-03-30', '15:00', 'arrival_time'])]
    #[TestWith(['2027-03-30', '14:59', 'arrival_time'])]
    #[TestWith(['2027-03-29', '23:00', 'arrival_date'])]
    public function test_arrival_must_be_after_the_departure(string $date, string $time, string $wrongField): void
    {
        $this->post('/trips', $this->validData(['arrival_date' => $date, 'arrival_time' => $time]))
            ->assertSessionHasErrors([$wrongField => 'A chegada deve ser depois da saída.'])
            ->assertSessionDoesntHaveErrors($wrongField === 'arrival_date' ? 'arrival_time' : 'arrival_date');
    }

    public function test_trip_lasts_at_most_90_days(): void
    {
        $this->post('/trips', $this->validData(['departure_time' => '08:00', 'arrival_date' => '2027-06-28', 'arrival_time' => '08:01']))
            ->assertSessionHasErrors(['arrival_date' => 'Uma viagem dura no máximo 90 dias. Confira a data de chegada.']);

        $this->post('/trips', $this->validData(['departure_time' => '08:00', 'arrival_date' => '2027-06-28', 'arrival_time' => '08:00']))
            ->assertSessionHasNoErrors();
    }

    public function test_longer_trip_that_is_already_saved_can_still_be_edited(): void
    {
        $trip = Trip::factory()->create(['departure_at' => '2027-03-30 15:00', 'arrival_at' => '2028-03-30 15:00']);
        $data = $this->validData(['arrival_date' => '2028-03-30', 'arrival_time' => '15:00']);

        $this->put("/trips/{$trip->id}", $data)->assertSessionHasNoErrors();
        $this->put("/trips/{$trip->id}", [...$data, 'arrival_time' => '16:00'])->assertSessionHasErrors('arrival_date');
    }

    public function test_trip_in_progress_cannot_be_moved_to_the_past(): void
    {
        $trip = Trip::factory()->create(['departure_at' => '2027-03-30 15:00', 'arrival_at' => '2027-03-31 02:30']);
        $wrongYear = $this->validData(['departure_date' => '2026-03-30', 'arrival_date' => '2026-03-31']);

        foreach ([fn () => $this->post('/trips', $wrongYear), fn () => $this->put("/trips/{$trip->id}", $wrongYear)] as $save) {
            $save()->assertSessionHasErrors(['arrival_date' => 'Com esta data, a viagem já teria chegado. Confira o ano ou mude o status para "Concluída".']);
        }

        $this->post('/trips', [...$wrongYear, 'status' => 'completed'])->assertSessionHasNoErrors();
    }

    public function test_trip_that_arrived_can_be_corrected_before_it_is_completed(): void
    {
        $trip = Trip::factory()->create(['departure_at' => '2026-12-20 08:00', 'arrival_at' => '2026-12-20 14:00']);

        $this->put("/trips/{$trip->id}", $this->validData(['departure_date' => '2026-12-20', 'departure_time' => '08:00', 'arrival_date' => '2026-12-20', 'arrival_time' => '16:00']))
            ->assertSessionHasNoErrors();
    }

    #[TestWith([TripStatus::Completed])]
    #[TestWith([TripStatus::Canceled])]
    public function test_old_trip_does_not_go_back_to_in_progress(TripStatus $status): void
    {
        $trip = Trip::factory()->create(['status' => $status, 'departure_at' => '2026-12-20 08:00', 'arrival_at' => '2026-12-20 14:00']);
        $data = $this->validData(['departure_date' => '2026-12-20', 'departure_time' => '08:00', 'arrival_date' => '2026-12-20', 'arrival_time' => '14:00']);

        $this->put("/trips/{$trip->id}", $data)
            ->assertSessionHasErrors(['status' => 'A data desta viagem já passou, e ela não volta para "Em andamento".'])
            ->assertSessionDoesntHaveErrors('arrival_date');

        $this->assertSame($status, $trip->refresh()->status);

        // Remarcada para depois de hoje, ela pode acontecer.
        $this->put("/trips/{$trip->id}", $this->validData())->assertSessionHasNoErrors();
    }

    public function test_wrong_year_when_reopening_is_shown_in_the_date(): void
    {
        $trip = Trip::factory()->create(['status' => TripStatus::Canceled, 'departure_at' => '2026-12-28 08:00', 'arrival_at' => '2026-12-28 14:00']);

        $this->put("/trips/{$trip->id}", $this->validData(['departure_date' => '2025-12-28', 'arrival_date' => '2025-12-29']))
            ->assertSessionHasErrors(['arrival_date' => 'Com esta data, a viagem já teria chegado. Confira o ano ou mude o status para "Concluída".'])
            ->assertSessionDoesntHaveErrors('status');
    }

    public function test_trip_is_completed_only_after_the_departure(): void
    {
        $trip = Trip::factory()->create();
        $completed = $this->validData(['status' => 'completed']);

        $this->travelTo('2027-03-30 14:59:59');
        $this->put("/trips/{$trip->id}", $completed)->assertSessionHasErrors(['status' => self::HAS_NOT_LEFT]);
        $this->assertSame(TripStatus::InProgress, $trip->refresh()->status);

        $this->travelTo('2027-03-30 15:00:00');
        $this->put("/trips/{$trip->id}", $completed)->assertSessionHasNoErrors();
        $this->assertSame(TripStatus::Completed, $trip->refresh()->status);
    }

    public function test_completed_trip_cannot_be_moved_to_the_future(): void
    {
        $this->travelTo('2027-04-10 10:00');
        $trip = Trip::factory()->create(['status' => TripStatus::Completed, 'departure_at' => '2027-03-30 15:00', 'arrival_at' => '2027-03-31 02:30']);

        $this->put("/trips/{$trip->id}", $this->validData(['status' => 'completed', 'departure_date' => '2027-04-20', 'arrival_date' => '2027-04-21']))
            ->assertSessionHasErrors(['status' => self::HAS_NOT_LEFT]);

        $this->assertSame('2027-03-30', $trip->refresh()->departure_at->toDateString());
    }

    public function test_new_trip_is_created_as_completed_only_if_it_already_left(): void
    {
        $this->travelTo('2027-03-01');
        $this->post('/trips', $this->validData(['status' => 'completed']))->assertSessionHasErrors(['status' => self::HAS_NOT_LEFT]);
        $this->assertDatabaseEmpty('trips');

        // Uma viagem antiga pode ser registrada depois que aconteceu.
        $this->travelTo('2027-05-01');
        $this->post('/trips', $this->validData(['status' => 'completed']))->assertSessionHasNoErrors();
    }

    public function test_status_error_appears_on_the_page_and_the_choice_stays(): void
    {
        $this->travelTo('2027-03-01');

        $response = $this->from('/trips/create')->followingRedirects()
            ->post('/trips', $this->validData(['status' => 'completed']))
            ->assertSeeInOrder(['Status da viagem', self::HAS_NOT_LEFT, 'Informações da viagem:']);

        $this->assertMatchesRegularExpression('/value="completed"[^>]*selected/', $response->getContent());
        $this->assertMatchesRegularExpression('/<select\s+name="status"[^>]*aria-invalid="true" aria-describedby="status-error"/', $response->getContent());
    }

    #[TestWith(['departure_date', ''])]
    #[TestWith(['departure_time', '25:00'])]
    public function test_status_is_not_checked_without_a_valid_departure(string $field, string $value): void
    {
        $this->post('/trips', $this->validData(['status' => 'completed', $field => $value]))
            ->assertSessionHasErrors($field)
            ->assertSessionDoesntHaveErrors('status');
    }

    public function test_page_opens_with_the_trip_data(): void
    {
        $trip = Trip::factory()->for($this->vehicle)->for($this->driver)->create([
            'destination' => 'Gramado', 'status' => TripStatus::Completed, 'departure_at' => '2027-03-30 15:00', 'arrival_at' => '2027-03-30 21:15', 'ticket_price' => 1250.5,
        ]);

        $response = $this->get("/trips/{$trip->id}/edit")->assertOk()
            ->assertSeeInOrder(['<h1', 'Pelotas', 'Gramado', '</h1>'], false)
            ->assertSee('value="2027-03-30"', false)
            ->assertSee('value="15:00"', false)
            ->assertSee('value="21:15"', false)
            ->assertSee('value="R$ 1.250,50"', false)
            ->assertSee('Salvar alterações');

        $this->assertMatchesRegularExpression('/value="completed"[^>]*selected/', $response->getContent());
        $this->assertMatchesRegularExpression("/value=\"{$this->vehicle->id}\"\s+selected/", $response->getContent());
    }

    public function test_trip_is_updated_and_returns_to_the_same_list(): void
    {
        $trip = Trip::factory()->create();

        $this->put("/trips/{$trip->id}?rule=tourism&page=2", $this->validData(['status' => 'canceled']))
            ->assertRedirect('/trips?rule=tourism&page=2')
            ->assertSessionHas('success', 'Viagem atualizada.');

        $this->assertSame(TripStatus::Canceled, $trip->refresh()->status);
    }

    public function test_typed_price_comes_back_unchanged_after_an_error(): void
    {
        $this->from('/trips/create')->followingRedirects()
            ->post('/trips', $this->validData(['name' => '']))
            ->assertSee('value="R$ 1.250,50"', false);
    }

    public function test_visitors_cannot_open_or_save(): void
    {
        $this->post('/logout');

        $this->get('/trips/create')->assertRedirect('/login');
        $this->post('/trips', $this->validData())->assertRedirect('/login');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'status' => 'in_progress',
            'name' => 'ChocoFest',
            'rule' => 'tourism',
            'departure_date' => '2027-03-30',
            'departure_time' => '15:00',
            'origin' => 'Pelotas',
            'destination' => 'Gramado',
            'ticket_price' => 'R$ 1.250,50',
            'arrival_date' => '2027-03-31',
            'arrival_time' => '02:30',
            'vehicle_id' => $this->vehicle->id,
            'driver_id' => $this->driver->id,
            ...$overrides,
        ];
    }
}
