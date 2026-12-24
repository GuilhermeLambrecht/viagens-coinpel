<?php

namespace Tests\Feature\Trips;

use App\Enums\ContractStatus;
use App\Models\Contract;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Mudar uma viagem que alguém já comprou.
 */
class SoldTripTest extends TestCase
{
    use RefreshDatabase;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->actingAs(User::factory()->create());

        $this->trip = Trip::factory()->create([
            'name' => 'ChocoFest',
            'origin' => 'Pelotas',
            'destination' => 'Gramado',
            'departure_at' => '2026-12-28 08:00',
            'arrival_at' => '2026-12-28 14:00',
        ]);
    }

    #[TestWith(['departure_date', '2026-12-27'])]
    #[TestWith(['departure_time', '09:00'])]
    #[TestWith(['arrival_date', '2026-12-29'])]
    #[TestWith(['arrival_time', '15:00'])]
    #[TestWith(['origin', 'Rio Grande'])]
    #[TestWith(['destination', 'Canela'])]
    public function test_changing_the_route_or_the_time_asks_for_a_confirmation(string $field, string $value): void
    {
        $this->sell(3);
        $before = $this->trip->getAttributes();

        $this->put($this->url(), $this->data([$field => $value]))->assertSessionHasErrors(['confirmed' => '3 pessoas já compraram esta viagem.']);
        $this->assertEquals($before, $this->trip->refresh()->getAttributes());

        $this->put($this->url(), $this->data([$field => $value, 'confirmed' => '1']))->assertSessionHas('success', 'Viagem atualizada.');
        $this->assertNotEquals($before, $this->trip->refresh()->getAttributes());
    }

    public function test_page_opens_the_window_and_keeps_what_was_typed(): void
    {
        $this->sell(1);

        $this->get($this->url('/edit'))->assertDontSee('Mudar viagem já vendida');

        $this->from($this->url('/edit'))->followingRedirects()->put($this->url(), $this->data(['destination' => 'Canela']))
            ->assertSeeInOrder(['value="Canela"', 'Mudar viagem já vendida', '1 pessoa já comprou esta viagem.', 'Cancelar', 'Salvar'], false);
    }

    public function test_other_changes_are_saved_without_asking(): void
    {
        $this->sell(3);

        $this->put($this->url(), $this->data(['name' => 'ChocoFest 2026', 'ticket_price' => 'R$ 99,00', 'rule' => 'college']))->assertSessionHasNoErrors();
        $this->assertSame('ChocoFest 2026', $this->trip->refresh()->name);
    }

    public function test_trip_that_nobody_is_waiting_for_changes_without_asking(): void
    {
        $this->sell(2, ContractStatus::Canceled);

        $this->put($this->url(), $this->data(['destination' => 'Canela']))->assertSessionHasNoErrors();

        // Depois da chegada, a mudança só corrige o registro.
        $this->sell(2);
        $this->travelTo('2026-12-30 10:00');

        $this->put($this->url(), $this->data(['destination' => 'Gramado']))->assertSessionHasNoErrors();
    }

    public function test_other_errors_come_before_the_window(): void
    {
        $this->sell(3);

        $this->put($this->url(), $this->data(['destination' => 'Canela', 'name' => '']))
            ->assertSessionHasErrors('name')
            ->assertSessionDoesntHaveErrors('confirmed');
    }

    private function sell(int $seats, ContractStatus $status = ContractStatus::Paid): void
    {
        Contract::factory()->count($seats)->for($this->trip)->create(['status' => $status]);
    }

    private function url(string $page = ''): string
    {
        return "/trips/{$this->trip->id}{$page}";
    }

    /**
     * Os dados atuais da viagem, como o formulário envia.
     *
     * @param  array<string, string>  $overrides
     * @return array<string, mixed>
     */
    private function data(array $overrides): array
    {
        return [
            'status' => 'in_progress',
            'name' => 'ChocoFest',
            'rule' => 'tourism',
            'departure_date' => '2026-12-28',
            'departure_time' => '08:00',
            'origin' => 'Pelotas',
            'destination' => 'Gramado',
            'ticket_price' => $this->trip->formattedTicketPrice(),
            'arrival_date' => '2026-12-28',
            'arrival_time' => '14:00',
            'vehicle_id' => $this->trip->vehicle_id,
            'driver_id' => $this->trip->driver_id,
            ...$overrides,
        ];
    }
}
