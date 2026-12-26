<?php

namespace Tests\Feature\Contracts;

use App\Enums\ContractStatus;
use App\Enums\PaymentMethod;
use App\Enums\TripStatus;
use App\Models\Activity;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Depois da venda: receber, desfazer, mudar o vencimento e achar quem está atrasado.
 */
class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private const UNDO_REFUSED = 'Este recebimento não pode mais ser desfeito. Confira o contrato.';

    private const OPEN_WINDOW = "\$dispatch('open-window'";

    private User $user;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->user = User::factory()->create(['name' => 'Maria Reis']);
        $this->actingAs($this->user);

        $this->trip = Trip::factory()->create(['name' => 'ChocoFest', 'departure_at' => '2026-12-28 15:00', 'arrival_at' => '2026-12-28 22:00']);
    }

    public function test_contract_is_paid_when_the_last_payment_is_received(): void
    {
        $contract = $this->contract(['100.00' => '2026-12-23', '290.50' => '2026-12-28']);
        [$first, $second] = $contract->payments;

        $this->from('/contracts?search=ana')->post("/payments/{$first->id}/receipt", ['payment_method' => 'pix'])
            ->assertRedirect('/contracts?search=ana')
            ->assertSessionHas('success', 'Pagamento de R$ 100,00 recebido.');

        $this->assertSame(ContractStatus::Pending, $contract->refresh()->status);
        $this->assertSame([PaymentMethod::Pix, '2026-12-23 10:00:00', $this->user->id], [$first->refresh()->method, $first->received_at->toDateTimeString(), $first->receiver_id]);
        $this->assertFalse($second->refresh()->isReceived());

        $this->post("/payments/{$second->id}/receipt", ['payment_method' => 'cash'])->assertSessionHas('success', 'Pagamento de R$ 290,50 recebido. O contrato está pago.');

        $this->assertSame(ContractStatus::Paid, $contract->refresh()->status);
    }

    public function test_receipt_made_by_mistake_is_undone(): void
    {
        $contract = $this->contract(['390.00' => '2026-12-28']);
        $payment = $contract->payments->sole();
        $payment->receive(PaymentMethod::Card, $this->user);

        $this->assertSame(ContractStatus::Paid, $contract->refresh()->status);

        $this->from("/contracts/{$contract->id}/edit")->delete("/payments/{$payment->id}/receipt")
            ->assertRedirect("/contracts/{$contract->id}/edit")
            ->assertSessionHas('success', 'O pagamento de R$ 390,00 voltou a ficar pendente.');

        $this->assertSame(ContractStatus::Pending, $contract->refresh()->status);
        $this->assertSame([null, null, null], [$payment->refresh()->received_at, $payment->method, $payment->receiver_id]);

        $this->delete("/payments/{$payment->id}/receipt")->assertSessionHas('error', self::UNDO_REFUSED);
    }

    public function test_undone_payment_does_not_go_past_a_departure_that_is_now_earlier(): void
    {
        $contract = $this->contract(['390.00' => '2026-12-28']);
        $payment = $contract->payments->sole();
        $payment->receive(PaymentMethod::Pix, $this->user);
        $this->trip->update(['departure_at' => '2026-12-26 15:00', 'arrival_at' => '2026-12-26 22:00']);

        $this->delete("/payments/{$payment->id}/receipt")->assertSessionHas('success');

        $this->assertSame(['2026-12-26', false], [$payment->refresh()->due_date->toDateString(), $payment->isReceived()]);
        $this->assertSame('Vencimento: de 28/12/2026 para 26/12/2026', Activity::latest('id')->value('details'));
    }

    #[TestWith([[]])]
    #[TestWith([['payment_method' => '']])]
    #[TestWith([['payment_method' => 'cheque']])]
    #[TestWith([['payment_method' => ['pix']]])]
    public function test_payment_method_is_required(array $data): void
    {
        $payment = $this->contract(['390.00' => '2026-12-28'])->payments->sole();

        $this->from('/contracts')->post("/payments/{$payment->id}/receipt", $data)->assertRedirect('/contracts')->assertSessionHas('error', 'Escolha a forma de pagamento.');

        $this->assertFalse($payment->refresh()->isReceived());
    }

    public function test_payment_is_not_received_twice(): void
    {
        $payment = $this->contract(['390.00' => '2026-12-28'])->payments->sole();
        $payment->receive(PaymentMethod::Pix, $this->user);

        $this->actingAs(User::factory()->create())->post("/payments/{$payment->id}/receipt", ['payment_method' => 'cash'])->assertSessionHas('error', Payment::NOT_COLLECTABLE);

        $this->assertSame([PaymentMethod::Pix, $this->user->id], [$payment->refresh()->method, $payment->receiver_id]);
    }

    public function test_canceled_contract_receives_and_undoes_nothing(): void
    {
        $contract = $this->contract(['100.00' => '2026-12-23', '290.00' => '2026-12-28']);
        [$received, $pending] = $contract->payments;
        $received->receive(PaymentMethod::Pix, $this->user);
        $this->put("/contracts/{$contract->id}", ['status' => 'canceled'])->assertSessionHasNoErrors();

        $this->post("/payments/{$pending->id}/receipt", ['payment_method' => 'pix'])->assertSessionHas('error', Payment::NOT_COLLECTABLE);
        $this->put("/payments/{$pending->id}", ['due_date' => '2026-12-26'])->assertSessionHas('error', Payment::NOT_COLLECTABLE);
        $this->delete("/payments/{$received->id}/receipt")->assertSessionHas('error', self::UNDO_REFUSED);

        $this->assertSame(ContractStatus::Canceled, $contract->refresh()->status);
        $this->assertSame([true, false], $contract->payments()->get()->map->isReceived()->all());

        // O que foi recebido continua na tela, sem nada para fazer.
        $this->get("/contracts/{$contract->id}/edit")->assertSee('Recebido em 23/12/2026, Pix, por Maria Reis')->assertDontSee('R$ 290,00')->assertDontSee($this->opens('undo-receipt'), false);
    }

    public function test_canceled_trip_has_nothing_more_to_receive(): void
    {
        $contract = $this->contract(['100.00' => '2026-12-20', '290.00' => '2026-12-28']);
        [$received, $pending] = $contract->payments;
        $received->receive(PaymentMethod::Pix, $this->user);
        $this->trip->update(['status' => TripStatus::Canceled]);

        $this->post("/payments/{$pending->id}/receipt", ['payment_method' => 'pix'])->assertSessionHas('error', Payment::NOT_COLLECTABLE);
        $this->get('/contracts')->assertDontSee($this->opens('receive-payment'), false);
        $this->get("/contracts/{$contract->id}/edit")
            ->assertSeeInOrder(['A viagem foi cancelada, então nada mais é recebido.', 'Recebido em 23/12/2026', 'Não recebido'])
            ->assertSee($this->opens('undo-receipt'), false)
            ->assertDontSee($this->opens('receive-payment'), false)
            ->assertDontSee($this->opens('change-due-date'), false);

        // Um recebimento marcado por engano ainda pode ser corrigido.
        $this->delete("/payments/{$received->id}/receipt")->assertSessionHas('success');
    }

    public function test_due_date_can_change_until_the_day_of_the_departure(): void
    {
        $payment = $this->contract(['390.00' => '2026-12-26'])->payments->sole();

        foreach (['2026-12-28', '2026-12-23'] as $date) {
            $this->from('/contracts')->put("/payments/{$payment->id}", ['due_date' => $date, 'amount' => '1'])->assertRedirect('/contracts')->assertSessionHas('success', 'Vencimento atualizado.');
            $this->assertSame([$date, '390.00'], [$payment->refresh()->due_date->toDateString(), $payment->amount]);
        }

        foreach (['2026-12-29', '2026-12-22', '', 'abc', ['2026-12-26']] as $date) {
            $this->put("/payments/{$payment->id}", ['due_date' => $date])->assertSessionHas('error', 'O vencimento deve ficar entre hoje e o dia da saída, 28/12/2026.');
        }

        $this->assertSame('2026-12-23', $payment->refresh()->due_date->toDateString());
    }

    public function test_due_date_of_a_received_payment_does_not_change(): void
    {
        $payment = $this->contract(['390.00' => '2026-12-26'])->payments->sole();
        $payment->receive(PaymentMethod::Pix, $this->user);

        $this->put("/payments/{$payment->id}", ['due_date' => '2026-12-27'])->assertSessionHas('error', Payment::NOT_COLLECTABLE);
        $this->assertSame('2026-12-26', $payment->refresh()->due_date->toDateString());
    }

    public function test_drawer_lists_each_payment_with_what_can_be_done(): void
    {
        $contract = $this->contract(['100.00' => '2026-12-20', '90.00' => '2026-12-22', '200.00' => '2026-12-28']);
        $contract->payments->first()->receive(PaymentMethod::Pix, $this->user);

        $this->get("/contracts/{$contract->id}/edit")->assertOk()->assertSeeInOrder([
            'Pagamentos</h3>',
            'R$ 100,00', 'Recebido em 23/12/2026, Pix, por Maria Reis', 'Desfazer',
            'R$ 90,00', 'Venceu em 22/12/2026', 'Atrasado', 'Mudar data de R$ 90,00, com vencimento em 22/12/2026', 'Receber R$ 90,00, com vencimento em 22/12/2026',
            'R$ 200,00', 'Vence em 28/12/2026', 'Mudar data', 'Receber',
            'Situação:', '<option value="pending" selected>Pendente</option>', '<option value="canceled" >Cancelado</option>',
        ], false);
    }

    public function test_due_date_does_not_change_after_the_departure_but_the_payment_can_be_received(): void
    {
        $contract = $this->contract(['390.00' => '2026-12-28']);
        $this->travelTo('2026-12-29 09:00');

        $this->get("/contracts/{$contract->id}/edit")
            ->assertSee('Venceu em 28/12/2026')
            ->assertSee($this->opens('receive-payment'), false)
            ->assertDontSee($this->opens('change-due-date'), false);
        $this->post("/payments/{$contract->payments->sole()->id}/receipt", ['payment_method' => 'pix'])->assertSessionHas('success');
    }

    public function test_menu_receives_the_payment_that_is_due_first(): void
    {
        $contract = $this->contract(['200.00' => '2026-12-28', '90.00' => '2026-12-25', '100.00' => '2026-12-20']);
        [$first, $second] = $contract->payments;
        $first->receive(PaymentMethod::Pix, $this->user);

        $window = Str::beforeLast(Js::from(['id' => 'receive-payment', 'url' => route('payments.receive', $second), 'name' => 'R$ 90,00 de Ana Martins na viagem ChocoFest'])->toHtml(), '}');

        foreach (['/contracts', "/trips/{$this->trip->id}/passengers"] as $page) {
            $this->get($page)->assertOk()->assertSee('id="receive-payment-title"', false)->assertSee($window, false);
        }

        $contract->payments()->pending()->get()->each->receive(PaymentMethod::Pix, $this->user);

        foreach (['/contracts', "/trips/{$this->trip->id}/passengers"] as $page) {
            $this->get($page)->assertSee('Pago')->assertDontSee(self::OPEN_WINDOW, false);
        }
    }

    public function test_only_who_owes_after_the_due_date_is_late(): void
    {
        $this->contract(['100.00' => '2026-12-22'], 'Vencido Ontem');
        $this->contract(['100.00' => '2026-12-23'], 'Vence Hoje');
        $this->contract(['100.00' => '2026-12-22'], 'Já Pagou')->payments->sole()->receive(PaymentMethod::Pix, $this->user);
        $this->contract(['100.00' => '2026-12-22'], 'Desistiu Antes')->update(['status' => ContractStatus::Canceled]);

        $parcial = $this->contract(['100.00' => '2026-12-20', '200.00' => '2026-12-27'], 'Pagou Parte');
        $parcial->payments->first()->receive(PaymentMethod::Pix, $this->user);

        $canceledTrip = Trip::factory()->create(['status' => TripStatus::Canceled]);
        $this->contract(['100.00' => '2026-12-22'], 'Viagem Cancelada', $canceledTrip);

        $this->get('/contracts?status=late')->assertOk()
            ->assertSee('Vencido Ontem')
            ->assertSee('1 contrato encontrado.')
            ->assertSee('<option value="late" selected>Atrasado</option>', false);

        // Quem pagou depois do vencimento não está mais atrasado.
        $this->assertFalse($parcial->payments->first()->isLate());

        // A lista completa marca o mesmo contrato, e só ele.
        $this->assertSame(['Vencido Ontem'], Contract::with(['client', 'trip', 'nextPayment'])->get()->filter->isLate()->pluck('client.name')->all());
        $this->assertSame(1, substr_count($this->get('/contracts')->getContent(), '>Atrasado</span>'));
        $this->assertSame(1, substr_count($this->get("/trips/{$this->trip->id}/passengers")->getContent(), '>Atrasado</span>'));

        $this->travelTo('2026-12-24 00:00');
        $this->get('/contracts?status=late')->assertSee('2 contratos encontrados.')->assertSee('Vence Hoje');
    }

    public function test_cards_of_the_trip_count_what_was_already_received(): void
    {
        $this->contract(['100.00' => '2026-12-23', '290.50' => '2026-12-28'])->payments->first()->receive(PaymentMethod::Pix, $this->user);

        $canceled = $this->contract(['70.00' => '2026-12-23', '30.00' => '2026-12-28'], 'Davi Reis');
        $canceled->payments->first()->receive(PaymentMethod::Pix, $this->user);
        $canceled->refresh()->update(['status' => ContractStatus::Canceled]);

        $this->get("/trips/{$this->trip->id}/passengers")->assertSeeInOrder(['Já pago', 'R$ 100,00', 'Falta receber', 'R$ 290,50']);
    }

    public function test_payment_received_before_this_table_existed_does_not_say_by_whom(): void
    {
        $contract = $this->contract(['390.00' => '2026-12-28']);
        $contract->payments->sole()->forceFill(['received_at' => '2026-12-01 09:00'])->save();

        $this->get("/contracts/{$contract->id}/edit")->assertSee('Recebido em 01/12/2026')->assertDontSee('Recebido em 01/12/2026,');
    }

    public function test_only_who_is_logged_in_changes_a_payment(): void
    {
        $payment = $this->contract(['390.00' => '2026-12-28'])->payments->sole();

        $this->post('/payments/99999/receipt', ['payment_method' => 'pix'])->assertNotFound();
        $this->post('/payments/abc/receipt')->assertNotFound();

        auth()->logout();

        $this->post("/payments/{$payment->id}/receipt", ['payment_method' => 'pix'])->assertRedirect('/login');
        $this->delete("/payments/{$payment->id}/receipt")->assertRedirect('/login');
        $this->put("/payments/{$payment->id}", ['due_date' => '2026-12-27'])->assertRedirect('/login');

        $this->assertFalse($payment->refresh()->isReceived());
    }

    /**
     * O botão que abre esta janela. O texto dele não serve, porque a própria janela pode ter um botão igual.
     */
    private function opens(string $window): string
    {
        return self::OPEN_WINDOW.', '.Str::beforeLast(Js::from(['id' => $window])->toHtml(), '}');
    }

    /**
     * Um contrato da ChocoFest com estes pagamentos, na forma valor => vencimento.
     *
     * @param  array<string, string>  $payments
     */
    private function contract(array $payments, string $client = 'Ana Martins', ?Trip $trip = null): Contract
    {
        $contract = Contract::factory()
            ->for(Client::factory()->state(['name' => $client]))
            ->for($trip ?? $this->trip)
            ->create(['price' => array_sum(array_map(floatval(...), array_keys($payments)))]);

        $contract->payments()->delete();

        foreach ($payments as $amount => $dueDate) {
            $contract->payments()->create(['amount' => $amount, 'due_date' => $dueDate]);
        }

        return $contract->load('payments');
    }
}
