<?php

namespace Tests\Feature\Trips;

use App\Enums\ContractStatus;
use App\Enums\PaymentMethod;
use App\Enums\TripStatus;
use App\Models\Activity;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\Refund;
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

    public function test_canceling_asks_for_a_confirmation(): void
    {
        $this->sell(3, ContractStatus::Pending);

        $this->put($this->url(), $this->data(['status' => 'canceled']))->assertSessionHasErrors(['confirmed' => '3 pessoas já compraram esta viagem.']);
        $this->assertSame(TripStatus::InProgress, $this->trip->refresh()->status);

        $this->put($this->url(), $this->data(['status' => 'canceled', 'confirmed' => '1']))->assertSessionHas('success', 'Viagem atualizada.');
        $this->assertSame(TripStatus::Canceled, $this->trip->refresh()->status);

        // Já cancelada, ninguém mais conta com ela.
        $this->put($this->url(), $this->data(['status' => 'canceled', 'destination' => 'Canela']))->assertSessionHasNoErrors();
    }

    public function test_canceling_tells_how_much_needs_to_be_refunded(): void
    {
        Contract::factory()->for($this->trip)->create(['price' => 390.5, 'status' => ContractStatus::Paid]);
        Contract::factory()->for($this->trip)->create(['price' => 40, 'status' => ContractStatus::Pending]);

        // Quem já tinha desistido também tem dinheiro a receber de volta, mas não vai viajar.
        $gaveUp = Contract::factory()->for($this->trip)->create(['price' => 100, 'status' => ContractStatus::Paid]);
        $gaveUp->update(['status' => ContractStatus::Canceled, 'cancellation_fee' => 20]);

        $this->put($this->url(), $this->data(['status' => 'canceled']))
            ->assertSessionHasErrors(['confirmed' => '2 pessoas já compraram esta viagem. Já foram pagos R$ 390,50, que precisam ser devolvidos.']);

        $this->put($this->url('?page=2'), $this->data(['status' => 'canceled', 'confirmed' => '1']))
            ->assertRedirect('/trips?page=2')
            ->assertSessionHas('success', 'Viagem atualizada. Veja quem precisa ser reembolsado em "Ver passageiros".');

        // Uma mudança depois do cancelamento não repete o aviso.
        $this->put($this->url(), $this->data(['status' => 'canceled', 'name' => 'ChocoFest 2']))->assertSessionHas('success', 'Viagem atualizada.');
    }

    public function test_reopening_tells_that_who_was_refunded_stays_out(): void
    {
        $this->sell(2);
        $this->trip->update(['status' => TripStatus::Canceled]);
        Refund::give($this->trip->contracts()->first(), PaymentMethod::Pix, User::factory()->create());

        $this->put($this->url(), $this->data([]))->assertSessionHasErrors(['confirmed' => '1 pessoa já comprou esta viagem. Quem já foi reembolsado continua com o contrato cancelado.']);

        // Com todos reembolsados, a viagem volta vazia, e é quando o aviso mais importa.
        Refund::give($this->trip->contracts()->whereNot('status', ContractStatus::Canceled)->first(), PaymentMethod::Pix, User::factory()->create());
        $this->put($this->url(), $this->data([]))->assertSessionHasErrors(['confirmed' => 'Quem já foi reembolsado continua com o contrato cancelado.']);
        $this->sell(1);

        // Em uma viagem que não estava cancelada, o reembolso é de quem desistiu, e não há o que avisar.
        $this->trip->update(['status' => TripStatus::InProgress]);
        $this->put($this->url(), $this->data(['destination' => 'Canela']))->assertSessionHasErrors(['confirmed' => '1 pessoa já comprou esta viagem.']);
    }

    public function test_reopening_earlier_does_not_count_the_payments_of_canceled_contracts(): void
    {
        $departure = $this->trip->departure_at->toDateString();

        foreach ([ContractStatus::Pending, ContractStatus::Canceled] as $status) {
            $contract = Contract::factory()->for($this->trip)->create(['price' => 100, 'status' => $status]);
            $contract->payments()->delete();
            Payment::factory()->for($contract)->create(['amount' => 100, 'due_date' => $departure]);
        }

        $this->trip->update(['status' => TripStatus::Canceled]);
        $earlier = $this->trip->departure_at->subDay()->toDateString();

        $this->put($this->url(), $this->data(['departure_date' => $earlier]))
            ->assertSessionHasErrors(['confirmed' => '1 pessoa já comprou esta viagem. 1 pagamento vai passar a vencer no novo dia da saída.']);

        $this->put($this->url(), $this->data(['departure_date' => $earlier, 'confirmed' => '1']))
            ->assertSessionHas('success', 'Viagem atualizada. 1 pagamento passou a vencer no dia da saída.');
    }

    public function test_canceling_after_the_trip_also_asks(): void
    {
        $this->sell(1);
        $this->travelTo('2026-12-30 10:00');

        $this->put($this->url(), $this->data(['status' => 'canceled']))->assertSessionHasErrors('confirmed');
    }

    #[TestWith([[]])]
    #[TestWith([['departure_date' => '2027-01-05', 'arrival_date' => '2027-01-05']])]
    public function test_reopening_asks_for_a_confirmation(array $changes): void
    {
        $this->sell(2);
        $this->trip->update(['status' => TripStatus::Canceled]);

        $this->put($this->url(), $this->data($changes))->assertSessionHasErrors(['confirmed' => '2 pessoas já compraram esta viagem.']);
        $this->put($this->url(), $this->data([...$changes, 'confirmed' => '1']))->assertSessionHasNoErrors();

        $this->assertSame(TripStatus::InProgress, $this->trip->refresh()->status);
    }

    #[TestWith([TripStatus::InProgress])]
    #[TestWith([TripStatus::Canceled])]
    public function test_moving_a_trip_to_the_past_or_to_the_future_asks_for_a_confirmation(TripStatus $status): void
    {
        $this->sell(1);
        $this->trip->update(['status' => $status]);

        $this->put($this->url(), $this->data(['status' => 'completed', 'departure_date' => '2026-12-20', 'arrival_date' => '2026-12-20']))->assertSessionHasErrors('confirmed');

        $this->travelTo('2026-12-30 10:00');

        $this->put($this->url(), $this->data(['departure_date' => '2027-01-05', 'arrival_date' => '2027-01-05']))->assertSessionHasErrors('confirmed');
    }

    public function test_window_tells_what_happens_when_canceling(): void
    {
        $this->sell(1);

        $this->from($this->url('/edit'))->followingRedirects()->put($this->url(), $this->data(['status' => 'canceled']))
            ->assertSeeInOrder(['Cancelar viagem já vendida', '1 pessoa já comprou esta viagem.', 'Voltar', 'Cancelar viagem']);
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

        $this->put($this->url(), $this->data(['destination' => 'Gramado', 'arrival_time' => '15:00']))->assertSessionHasNoErrors();
        $this->put($this->url(), $this->data(['status' => 'completed']))->assertSessionHasNoErrors();
    }

    public function test_trip_that_arrived_early_is_completed_without_asking(): void
    {
        $this->sell(2);
        $this->travelTo('2026-12-28 13:00');

        $this->put($this->url(), $this->data(['arrival_time' => '13:30']))->assertSessionHasErrors('confirmed');
        $this->put($this->url(), $this->data(['arrival_time' => '12:30', 'status' => 'completed']))->assertSessionHasNoErrors();
    }

    public function test_canceled_trip_that_did_happen_is_completed_without_asking(): void
    {
        $this->sell(2);
        $this->trip->update(['status' => TripStatus::Canceled]);
        $this->travelTo('2026-12-30 10:00');

        $this->put($this->url(), $this->data(['status' => 'completed']))->assertSessionHasNoErrors();
    }

    public function test_other_errors_come_before_the_window(): void
    {
        $this->sell(3);

        $this->put($this->url(), $this->data(['destination' => 'Canela', 'name' => '']))
            ->assertSessionHasErrors('name')
            ->assertSessionDoesntHaveErrors('confirmed');
    }

    public function test_nobody_travels_owing_when_the_trip_leaves_earlier(): void
    {
        $this->sell(2, ContractStatus::Pending);
        $this->sell(1);
        $this->sell(1, ContractStatus::Canceled);

        $dueDates = fn () => Payment::query()->orderBy('id')->pluck('due_date')->map->toDateString()->all();
        $earlier = $this->data(['departure_date' => '2026-12-26', 'arrival_date' => '2026-12-26']);

        // O aviso vem antes, porque os vencimentos não voltam sozinhos.
        $this->put($this->url(), $earlier)->assertSessionHasErrors(['confirmed' => '3 pessoas já compraram esta viagem. 2 pagamentos vão passar a vencer no novo dia da saída.']);
        $this->assertSame(['2026-12-28', '2026-12-28', '2026-12-28', '2026-12-28'], $dueDates());

        $this->put($this->url(), [...$earlier, 'confirmed' => '1'])->assertSessionHas('success', 'Viagem atualizada. 2 pagamentos passaram a vencer no dia da saída.');

        // O que já foi recebido e o contrato cancelado ficam como estavam.
        $this->assertSame(['2026-12-26', '2026-12-26', '2026-12-28', '2026-12-28'], $dueDates());
        $this->assertSame('Vencimento: de 28/12/2026 para 26/12/2026', Activity::latest('id')->value('details'));

        // O que já vence no dia da saída não conta de novo.
        $this->put($this->url(), $earlier)->assertSessionHas('success', 'Viagem atualizada.');

        // Com a saída mais tarde, o combinado com o cliente não muda.
        $this->put($this->url(), $this->data(['departure_date' => '2026-12-30', 'arrival_date' => '2026-12-30', 'confirmed' => '1']))->assertSessionHas('success', 'Viagem atualizada.');
        $this->assertSame(['2026-12-26', '2026-12-26', '2026-12-28', '2026-12-28'], $dueDates());
    }

    public function test_due_dates_do_not_change_in_a_trip_that_is_canceled(): void
    {
        $this->sell(1, ContractStatus::Pending);

        $canceled = $this->data(['status' => 'canceled', 'departure_date' => '2026-12-26', 'arrival_date' => '2026-12-26']);

        $this->put($this->url(), $canceled)->assertSessionHasErrors(['confirmed' => '1 pessoa já comprou esta viagem.']);
        $this->put($this->url(), [...$canceled, 'confirmed' => '1'])->assertSessionHas('success', 'Viagem atualizada.');
        $this->assertSame('2026-12-28', Payment::sole()->due_date->toDateString());

        // Se ela voltar, o prazo volta a valer.
        $this->put($this->url(), $this->data(['departure_date' => '2026-12-26', 'arrival_date' => '2026-12-26', 'confirmed' => '1']))->assertSessionHas('success', 'Viagem atualizada. 1 pagamento passou a vencer no dia da saída.');
        $this->assertSame('2026-12-26', Payment::sole()->due_date->toDateString());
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
