<?php

namespace Tests\Feature\Contracts;

use App\Enums\ContractStatus;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SeatLimitTest extends TestCase
{
    use RefreshDatabase;

    private const IS_FULL = 'A viagem ChocoFest não tem mais lugares.';

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->actingAs(User::factory()->create());

        $this->trip = Trip::factory()->for(Vehicle::factory()->state(['prefix' => 202, 'capacity' => 3]))->create([
            'name' => 'ChocoFest',
            'departure_at' => '2026-12-28 08:00',
            'arrival_at' => '2026-12-28 14:00',
        ]);
    }

    public function test_trip_is_sold_until_the_last_seat(): void
    {
        $this->sell(2);

        $this->post('/contracts', $this->validData())->assertSessionHasNoErrors();
        $this->post('/contracts', $this->validData())->assertSessionHasErrors(['purchase' => self::IS_FULL]);

        $this->assertSame(3, $this->trip->contracts()->count());
    }

    #[TestWith([0, '3 lugares livres'])]
    #[TestWith([2, '1 lugar livre'])]
    public function test_form_shows_how_many_seats_are_left(int $sold, string $seats): void
    {
        $this->sell($sold);

        $this->get('/contracts/create')->assertSee("<optgroup label=\"ChocoFest - 28/12/2026 08:00, veículo 202 ({$seats})\" >", false);
    }

    public function test_full_trip_is_listed_but_cannot_be_chosen(): void
    {
        $this->sell(3);

        $this->get('/contracts/create')->assertSee('<optgroup label="ChocoFest - 28/12/2026 08:00, veículo 202 (lotada)" disabled>', false);
    }

    public function test_trip_that_filled_up_during_the_sale_must_be_chosen_again(): void
    {
        $this->sell(2);
        $page = fn () => $this->from('/contracts/create')->followingRedirects()->post('/contracts', [...$this->validData(), 'client_id' => '']);
        $chosen = '<option value="'.$this->trip->id.'" selected>';

        $page()->assertSee($chosen, false);

        // Escolhida e desativada, a opção não seria enviada, e o segundo erro diria só que o campo é obrigatório.
        $this->sell(1);

        $page()->assertSee(self::IS_FULL)->assertDontSee($chosen, false);
    }

    public function test_sale_opened_from_a_trip_that_filled_up_says_it_only_once(): void
    {
        $page = "/trips/{$this->trip->id}/contracts/create";
        $this->sell(3);

        $this->from($page)->post('/contracts', $this->validData())->assertRedirect($page);

        $this->get($page)->assertSee(self::IS_FULL)->assertDontSee('não está à venda');
        $this->get($page)->assertSee('A viagem ChocoFest não está à venda.');
    }

    public function test_canceled_contract_frees_the_seat(): void
    {
        $this->sell(2);
        $contract = $this->sell(1);

        $this->post('/contracts', $this->validData())->assertSessionHasErrors(['purchase' => self::IS_FULL]);

        $this->put("/contracts/{$contract->id}", ['status' => 'canceled'])->assertSessionHasNoErrors();

        $this->post('/contracts', $this->validData())->assertSessionHasNoErrors();
    }

    public function test_contract_of_a_full_trip_can_still_be_paid_or_canceled(): void
    {
        $contract = $this->sell(3);

        $this->post("/payments/{$contract->nextPayment->id}/receipt", ['payment_method' => 'cash'])->assertSessionHas('success');
        $this->put("/contracts/{$contract->id}", ['status' => 'canceled'])->assertSessionHasNoErrors();

        $this->assertSame(1, $this->trip->seatsLeft());
    }

    /**
     * Vende lugares da viagem para clientes diferentes e devolve o último contrato.
     */
    private function sell(int $seats, ContractStatus $status = ContractStatus::Pending): ?Contract
    {
        return Contract::factory()->count($seats)->for($this->trip)->create(['status' => $status])->last();
    }

    /**
     * Uma passagem avulsa para um cliente novo.
     *
     * @return array<string, mixed>
     */
    private function validData(): array
    {
        return [
            'client_id' => Client::factory()->create()->id,
            'purchase' => $this->trip->id,
            'due_dates' => ['2026-12-28'],
        ];
    }
}
