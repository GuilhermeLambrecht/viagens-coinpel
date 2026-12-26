<?php

namespace Tests\Feature\Contracts;

use App\Enums\ActivityAction;
use App\Enums\ActivityModule;
use App\Enums\ContractStatus;
use App\Enums\PaymentMethod;
use App\Enums\TripStatus;
use App\Models\Activity;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Refund;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Quem cancelou recebe de volta o que pagou: menos a multa, se foi o cliente que desistiu, e tudo, se foi a agência.
 */
class RefundTest extends TestCase
{
    use RefreshDatabase;

    private const NOTHING_TO_REFUND = 'Este contrato não tem mais o que devolver. Confira o contrato e a viagem.';

    private const FEE_IS_FINAL = 'Esta multa não pode mais mudar. Confira o contrato e a viagem.';

    private const AMOUNT_CHANGED = 'O valor a devolver mudou. Confira o contrato e tente de novo.';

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

    public function test_client_who_gives_up_receives_what_was_paid_minus_the_fee(): void
    {
        $contract = $this->contract(received: 200, pending: 190.5);

        $this->put("/contracts/{$contract->id}?search=ana", ['status' => 'canceled', 'cancellation_fee' => 'R$ 45,50'])
            ->assertRedirect('/contracts?search=ana')
            ->assertSessionHas('success', 'Contrato atualizado. Falta devolver R$ 154,50 ao cliente.');

        $this->assertSame([ContractStatus::Canceled, '45.50'], [$contract->refresh()->status, $contract->cancellation_fee]);
        $this->assertTrue($contract->isToRefund());

        $this->from('/contracts?status=to_refund')->post("/contracts/{$contract->id}/refund", ['refund_method' => 'pix', 'refund_amount' => '154.50'])
            ->assertRedirect('/contracts?status=to_refund')
            ->assertSessionHas('success', 'Reembolso de R$ 154,50 registrado.');

        $refund = $contract->refresh()->refund;
        $this->assertSame(['154.50', PaymentMethod::Pix, $this->user->id, false], [$refund->amount, $refund->method, $refund->refunder_id, $refund->canceled_contract]);
        $this->assertFalse($contract->isToRefund());
    }

    public function test_without_a_fee_the_client_receives_everything(): void
    {
        $contract = $this->contract(received: 200);

        $this->put("/contracts/{$contract->id}", ['status' => 'canceled', 'cancellation_fee' => ''])->assertSessionHas('success', 'Contrato atualizado. Falta devolver R$ 200,00 ao cliente.');

        $this->assertSame('0.00', $contract->refresh()->cancellation_fee);
    }

    public function test_fee_can_be_everything_that_was_paid_and_then_there_is_nothing_to_refund(): void
    {
        $contract = $this->contract(received: 200);

        $this->put("/contracts/{$contract->id}", ['status' => 'canceled', 'cancellation_fee' => '200,00'])->assertSessionHas('success', 'Contrato atualizado.');

        $this->refund($contract, '0.00')->assertSessionHas('error', self::NOTHING_TO_REFUND);
        $this->get("/contracts/{$contract->id}/edit")->assertSee('Nada a devolver: a multa é tudo o que o cliente pagou.')->assertDontSee($this->opens('refund-client'), false);
        $this->assertDatabaseEmpty('refunds');
    }

    #[TestWith(['200,01', 'A multa não pode passar do que o cliente já pagou, R$ 200,00.'])]
    #[TestWith(['-1', 'O valor deve ficar entre R$ 0,00 e R$ 99.999,99.'])]
    #[TestWith(['abc', 'Informe um valor como R$ 40,00.'])]
    #[TestWith([['10'], 'Informe um valor como R$ 40,00.'])]
    public function test_wrong_fee_is_refused(mixed $fee, string $message): void
    {
        $contract = $this->contract(received: 200, pending: 100);

        $this->put("/contracts/{$contract->id}", ['status' => 'canceled', 'cancellation_fee' => $fee])->assertSessionHasErrors(['cancellation_fee' => $message]);

        $this->assertSame([ContractStatus::Pending, '0.00'], [$contract->refresh()->status, $contract->cancellation_fee]);
    }

    public function test_fee_comes_only_with_the_cancellation(): void
    {
        $contract = $this->contract(received: 200, pending: 100);

        $this->put("/contracts/{$contract->id}", ['status' => 'pending', 'cancellation_fee' => '50,00'])->assertSessionHas('success', 'Contrato atualizado.');
        $this->assertSame('0.00', $contract->refresh()->cancellation_fee);

        // Depois de cancelado, a multa só muda pela janela dela.
        $this->cancel($contract, 50);
        $this->put("/contracts/{$contract->id}", ['status' => 'canceled', 'cancellation_fee' => '10,00'])->assertSessionHasNoErrors();
        $this->assertSame('50.00', $contract->refresh()->cancellation_fee);
    }

    public function test_fee_is_asked_only_when_the_client_gives_up(): void
    {
        $contract = $this->contract(received: 200);
        $agencyNotice = 'A agência cancelou a viagem, então o cliente recebe de volta tudo o que pagou: R$ 200,00.';

        $this->get("/contracts/{$contract->id}/edit")->assertSee('name="cancellation_fee"', false)->assertDontSee($agencyNotice);

        $this->trip->update(['status' => TripStatus::Canceled]);
        $this->get("/contracts/{$contract->id}/edit")->assertDontSee('name="cancellation_fee"', false)->assertSee($agencyNotice);
    }

    public function test_who_paid_nothing_has_no_fee_and_no_refund(): void
    {
        $contract = $this->contract(pending: 300);

        $this->get("/contracts/{$contract->id}/edit")->assertDontSee('name="cancellation_fee"', false)->assertDontSee('id="refund-title"', false);
        $this->put("/contracts/{$contract->id}", ['status' => 'canceled', 'cancellation_fee' => '10,00'])->assertSessionHasErrors(['cancellation_fee' => 'A multa não pode passar do que o cliente já pagou, R$ 0,00.']);
        $this->put("/contracts/{$contract->id}", ['status' => 'canceled'])->assertSessionHas('success', 'Contrato atualizado.');

        $this->refund($contract, '0.00')->assertSessionHas('error', self::NOTHING_TO_REFUND);
        $this->get("/contracts/{$contract->id}/edit")->assertDontSee('id="refund-title"', false);
    }

    public function test_contract_that_is_still_valid_has_nothing_to_refund(): void
    {
        $contract = $this->contract(received: 200);

        $this->refund($contract, '200.00')->assertSessionHas('error', self::NOTHING_TO_REFUND);
        $this->put("/contracts/{$contract->id}/cancellation-fee", ['fee' => '10,00'])->assertSessionHas('error', self::FEE_IS_FINAL);

        $this->assertSame([ContractStatus::Paid, '0.00', null], [$contract->refresh()->status, $contract->cancellation_fee, $contract->refund]);
    }

    public function test_wrong_fee_can_be_corrected_until_the_refund(): void
    {
        $contract = $this->cancel($this->contract(received: 200), 50);
        $url = "/contracts/{$contract->id}/cancellation-fee";

        $this->from('/contracts')->put($url, ['fee' => 'R$ 20,00'])->assertRedirect('/contracts')->assertSessionHas('success', 'Multa atualizada. Falta devolver R$ 180,00.');
        $this->assertSame('Multa: de R$ 50,00 para R$ 20,00', Activity::latest('id')->value('details'));

        $this->put($url, ['fee' => '200,01'])->assertSessionHas('error', 'A multa não pode passar do que o cliente já pagou, R$ 200,00.');
        $this->put($url, ['fee' => '200,00'])->assertSessionHas('success', 'Multa atualizada. Não há nada para devolver.');
        $this->put($url, ['fee' => ''])->assertSessionHas('success', 'Multa atualizada. Falta devolver R$ 200,00.');
        $this->put($url, ['fee' => '30,00'])->assertSessionHas('success', 'Multa atualizada. Falta devolver R$ 170,00.');

        $this->refund($contract, '170.00')->assertSessionHas('success');
        $this->put($url, ['fee' => '10,00'])->assertSessionHas('error', self::FEE_IS_FINAL);
        $this->assertSame('30.00', $contract->refresh()->cancellation_fee);
        $this->get("/contracts/{$contract->id}/edit")->assertDontSee($this->opens('change-fee'), false);
    }

    public function test_refund_needs_the_method_and_the_amount_that_was_on_the_screen(): void
    {
        $contract = $this->cancel($this->contract(received: 200), 50);

        foreach (['', 'cheque', ['pix'], null] as $method) {
            $this->post("/contracts/{$contract->id}/refund", ['refund_method' => $method, 'refund_amount' => '150.00'])->assertSessionHas('error', 'Escolha a forma do reembolso.');
        }

        // Outra pessoa mudou a multa com a janela aberta.
        foreach (['200.00', '', ['150.00'], null] as $amount) {
            $this->post("/contracts/{$contract->id}/refund", ['refund_method' => 'pix', 'refund_amount' => $amount])->assertSessionHas('error', self::AMOUNT_CHANGED);
        }

        $this->assertDatabaseEmpty('refunds');
    }

    public function test_nobody_is_refunded_twice(): void
    {
        $contract = $this->cancel($this->contract(received: 200));

        $this->refund($contract, '200.00')->assertSessionHas('success');
        $this->actingAs(User::factory()->create())->post("/contracts/{$contract->id}/refund", ['refund_method' => 'cash', 'refund_amount' => '200.00'])->assertSessionHas('error', self::NOTHING_TO_REFUND);

        $this->assertSame([PaymentMethod::Pix, $this->user->id], [Refund::sole()->method, Refund::sole()->refunder_id]);
    }

    public function test_when_the_agency_cancels_the_trip_everything_is_refunded(): void
    {
        $contract = $this->contract(received: 200, pending: 100);
        $this->trip->update(['status' => TripStatus::Canceled]);

        $this->get("/contracts/{$contract->id}/edit")
            ->assertSeeInOrder(['Reembolso</h3>', 'R$ 200,00', 'A reembolsar', 'A agência cancelou a viagem, então o cliente recebe de volta tudo o que pagou: R$ 200,00.'], false)
            ->assertDontSee('name="cancellation_fee"', false)
            ->assertDontSee($this->opens('change-fee'), false);

        $this->put("/contracts/{$contract->id}", ['status' => 'canceled', 'cancellation_fee' => '50,00'])
            ->assertSessionHasErrors(['status' => 'A agência cancelou esta viagem, então não há multa. O cliente recebe tudo de volta.']);

        $this->refund($contract, '200.00')->assertSessionHas('success');

        // Se a viagem voltar, quem já recebeu o dinheiro não está mais nela.
        $this->assertSame([ContractStatus::Canceled, true], [$contract->refresh()->status, $contract->refund->canceled_contract]);
        $this->trip->update(['status' => TripStatus::InProgress]);
        $this->get("/trips/{$this->trip->id}/passengers")->assertDontSee('Ana Martins');
        $this->assertSame(0, $this->trip->soldSeats()->count());
    }

    public function test_contract_canceled_by_hand_in_a_canceled_trip_is_also_refunded_in_full(): void
    {
        $contract = $this->contract(received: 200);
        $this->trip->update(['status' => TripStatus::Canceled]);

        $this->put("/contracts/{$contract->id}", ['status' => 'canceled'])->assertSessionHas('success', 'Contrato atualizado. Falta devolver R$ 200,00 ao cliente.');
        $this->put("/contracts/{$contract->id}/cancellation-fee", ['fee' => '10,00'])->assertSessionHas('error', self::FEE_IS_FINAL);
        $this->refund($contract, '200.00')->assertSessionHas('success');
    }

    public function test_wrong_fee_can_still_be_corrected_after_the_agency_cancels_the_trip(): void
    {
        $contract = $this->cancel($this->contract(received: 200), 150);
        $this->trip->update(['status' => TripStatus::Canceled]);

        $this->get("/contracts/{$contract->id}/edit")->assertSee('Mudar multa');
        $this->put("/contracts/{$contract->id}/cancellation-fee", ['fee' => '15,00'])->assertSessionHas('success', 'Multa atualizada. Falta devolver R$ 185,00.');
        $this->put("/contracts/{$contract->id}/cancellation-fee", ['fee' => ''])->assertSessionHas('success', 'Multa atualizada. Falta devolver R$ 200,00.');

        // Sem multa, ele passa a ser como os outros da viagem que a agência cancelou.
        $this->put("/contracts/{$contract->id}/cancellation-fee", ['fee' => '10,00'])->assertSessionHas('error', self::FEE_IS_FINAL);
    }

    #[TestWith([0, ContractStatus::Paid])]
    #[TestWith([100, ContractStatus::Pending])]
    public function test_undoing_a_refund_of_a_canceled_trip_brings_the_contract_back(float $pending, ContractStatus $status): void
    {
        $contract = $this->contract(received: 200, pending: $pending);
        $this->contract('Bruno Costa', pending: 300);
        $this->trip->update(['status' => TripStatus::Canceled]);
        $this->refund($contract, '200.00');

        $this->from("/contracts/{$contract->id}/edit")->delete("/contracts/{$contract->id}/refund")
            ->assertRedirect("/contracts/{$contract->id}/edit")
            ->assertSessionHas('success', 'O reembolso de R$ 200,00 voltou a ficar pendente.');

        $this->assertSame($status, $contract->refresh()->status);
        $this->assertTrue($contract->isToRefund());

        $this->delete("/contracts/{$contract->id}/refund")->assertSessionHas('error', 'Este reembolso já foi desfeito. Confira o contrato.');
    }

    public function test_contract_that_the_client_canceled_stays_canceled_when_the_refund_is_undone(): void
    {
        $contract = $this->cancel($this->contract(received: 200), 50);
        $this->trip->update(['status' => TripStatus::Canceled]);
        $this->refund($contract, '150.00')->assertSessionHas('success');

        $this->delete("/contracts/{$contract->id}/refund")->assertSessionHas('success');

        $this->assertSame([ContractStatus::Canceled, '50.00', true], [$contract->refresh()->status, $contract->cancellation_fee, $contract->isToRefund()]);
    }

    public function test_refunded_contract_does_not_come_back_after_the_trip_is_on_sale_again(): void
    {
        $contract = $this->contract(received: 200);
        $this->trip->update(['status' => TripStatus::Canceled]);
        $this->refund($contract, '200.00');
        $this->trip->update(['status' => TripStatus::InProgress]);

        $this->delete("/contracts/{$contract->id}/refund")->assertSessionHas('success', 'O reembolso de R$ 200,00 voltou a ficar pendente. O contrato continua cancelado.');

        $this->assertSame([ContractStatus::Canceled, true], [$contract->refresh()->status, $contract->isToRefund()]);
    }

    public function test_undoing_does_not_leave_the_client_with_two_contracts_in_the_same_trip(): void
    {
        $contract = $this->contract(received: 200);
        $this->trip->update(['status' => TripStatus::Canceled]);
        $this->refund($contract, '200.00');

        // A viagem voltou, o cliente comprou de novo, e ela foi cancelada outra vez.
        Contract::factory()->for($contract->client)->for($this->trip)->create();

        $this->delete("/contracts/{$contract->id}/refund")->assertSessionHas('success');

        $this->assertSame(ContractStatus::Canceled, $contract->refresh()->status);
    }

    public function test_undoing_does_not_go_over_the_seats_of_the_vehicle(): void
    {
        $contract = $this->contract(received: 200);
        $this->trip->update(['status' => TripStatus::Canceled]);
        $this->refund($contract, '200.00');

        // A viagem voltou, o lugar foi vendido para outra pessoa, e ela foi cancelada outra vez.
        $this->contract('Bruno Costa', pending: 300);
        $this->trip->vehicle->update(['capacity' => 1]);

        $this->delete("/contracts/{$contract->id}/refund")->assertSessionHas('success', 'O reembolso de R$ 200,00 voltou a ficar pendente. O contrato continua cancelado.');

        $this->assertSame([ContractStatus::Canceled, 1], [$contract->refresh()->status, $this->trip->soldSeats()->count()]);
    }

    public function test_receipt_cannot_be_undone_after_the_refund(): void
    {
        $contract = $this->contract(received: 200);
        $this->trip->update(['status' => TripStatus::Canceled]);
        $this->refund($contract, '200.00');

        $this->delete("/payments/{$contract->payments()->sole()->id}/receipt")->assertSessionHas('error', 'Este recebimento não pode mais ser desfeito. Confira o contrato.');
    }

    public function test_filter_finds_the_same_contracts_that_the_list_points_out(): void
    {
        $canceledTrip = Trip::factory()->create(['name' => 'Fenadoce', 'status' => TripStatus::Canceled]);

        $this->cancel($this->contract('Desistiu', received: 200), 50);
        $this->contract('Viagem Cancelada', received: 200, trip: $canceledTrip);
        $this->contract('Pagou Parte', received: 100, pending: 100, trip: $canceledTrip);

        $this->contract('Vai Viajar', received: 200);
        $this->contract('Não Pagou', pending: 200, trip: $canceledTrip);
        $this->cancel($this->contract('Multa Total', received: 200), 200);
        $this->cancel($this->contract('Desistiu Sem Pagar', pending: 200));
        $this->refund($this->cancel($this->contract('Já Recebeu', received: 200)), '200.00')->assertSessionHas('success');

        $expected = ['Desistiu', 'Pagou Parte', 'Viagem Cancelada'];

        $this->assertSame($expected, Contract::toRefund()->with('client')->get()->pluck('client.name')->sort()->values()->all());
        $this->assertSame($expected, Contract::with(['client', 'trip'])->withMoney()->get()->filter->isToRefund()->pluck('client.name')->sort()->values()->all());

        $page = $this->get('/contracts?status=to_refund')->assertOk()
            ->assertSee('3 contratos encontrados.')
            ->assertSee('<option value="to_refund" selected>A reembolsar</option>', false)
            ->assertSeeText('Devolver R$ 150,00')
            ->assertDontSee('Já Recebeu')
            ->getContent();

        $this->assertSame(3, substr_count($page, '>A reembolsar</span>'));

        $page = $this->get('/contracts')->getContent();
        $this->assertSame([3, 1], [substr_count($page, '>A reembolsar</span>'), substr_count($page, '>Reembolsado</span>')]);
    }

    public function test_menu_opens_the_window_with_the_amount(): void
    {
        $contract = $this->contract(received: 200);
        $this->trip->update(['status' => TripStatus::Canceled]);

        $window = $this->window(['id' => 'refund-client', 'url' => route('contracts.refund', $contract), 'name' => 'Ana Martins na viagem ChocoFest', 'amount' => '200.00', 'price' => 'R$ 200,00']);

        foreach (['/contracts', "/trips/{$this->trip->id}/passengers", "/contracts/{$contract->id}/edit"] as $page) {
            $this->get($page)->assertOk()->assertSee('id="refund-client-title"', false)->assertSee($window, false)->assertSee('name="refund_amount" :value="amount"', false);
        }

        $this->refund($contract, '200.00');

        foreach (['/contracts', "/trips/{$this->trip->id}/passengers"] as $page) {
            $this->get($page)->assertSee('Reembolsado')->assertDontSee($this->opens('refund-client'), false);
        }

        $this->get("/contracts/{$contract->id}/edit")
            ->assertSeeInOrder(['Reembolso</h3>', 'R$ 200,00', 'Devolvido em 23/12/2026, Pix, por Maria Reis', 'Desfazer'], false)
            ->assertSee($this->opens('undo-refund'), false);
    }

    public function test_drawer_shows_the_fee_and_what_is_left_to_refund(): void
    {
        $contract = $this->cancel($this->contract(received: 200), 50);

        $this->get("/contracts/{$contract->id}/edit")
            ->assertSeeInOrder(['Reembolso</h3>', 'R$ 50,00', 'Multa, que fica com a agência', 'Mudar multa', 'R$ 150,00', 'A reembolsar', 'Reembolsar'], false)
            ->assertSee('A multa vai até R$ 200,00, que é o que o cliente já pagou.');

        $contract->update(['cancellation_fee' => 0]);

        $this->get("/contracts/{$contract->id}/edit")->assertSeeInOrder(['Sem multa', 'O cliente recebe tudo o que pagou', 'Mudar multa', 'R$ 200,00']);
    }

    public function test_passengers_of_a_canceled_trip_show_every_refund(): void
    {
        $this->contract('Ana Martins', received: 200, pending: 100);
        $this->contract('Bruno Costa', pending: 300);
        $this->cancel($this->contract('Carla Dias', received: 80), 30);
        $this->cancel($this->contract('Davi Reis', pending: 90));
        $refunded = $this->contract('Elisa Nunes', received: 70.5);
        $this->contract('Outra Viagem', received: 999, trip: Trip::factory()->create(['status' => TripStatus::Canceled]));

        // Antes do cancelamento, só quem vai viajar.
        $this->get("/trips/{$this->trip->id}/passengers")->assertSeeInOrder(['Já pago', 'R$ 270,50', 'Falta receber', 'R$ 400,00'])->assertDontSee('Carla Dias');

        $this->trip->update(['status' => TripStatus::Canceled]);
        $this->refund($refunded, '70.50')->assertSessionHas('success');

        $this->get("/trips/{$this->trip->id}/passengers")->assertOk()
            ->assertSeeInOrder(['Já pago', 'R$ 350,50', 'Multas', 'R$ 30,00', 'Já devolvido', 'R$ 70,50', 'Falta devolver', 'R$ 250,00', 'Ana Martins', 'Bruno Costa', 'Carla Dias', 'Elisa Nunes'])
            ->assertDontSee('Davi Reis')
            ->assertDontSee('Outra Viagem');

        // No papel, que é de quem vai viajar, não entra quem desistiu nem quem já recebeu o dinheiro.
        $this->get("/trips/{$this->trip->id}/boarding-list")->assertSeeInOrder(['Ana Martins', 'Bruno Costa'])->assertDontSee('Carla Dias')->assertDontSee('Elisa Nunes');
    }

    public function test_log_tells_who_refunded_and_who_undid(): void
    {
        $contract = $this->cancel($this->contract(received: 200), 50);
        $name = 'o reembolso de R$ 150,00 de Ana Martins na viagem ChocoFest';
        $before = Activity::count();

        $this->refund($contract, '150.00');
        $this->assertLastActivity(ActivityAction::Refunded, "Fez {$name}");

        $this->delete("/contracts/{$contract->id}/refund");
        $this->assertLastActivity(ActivityAction::RefundUndone, "Desfez {$name}");

        // Um registro para cada ação, sem repetir como cadastro ou exclusão.
        $this->assertSame($before + 2, Activity::count());

        $this->get('/activities?action=refunded&module=refunds')->assertOk()->assertSee("Fez {$name}")->assertDontSee("Desfez {$name}");
    }

    public function test_only_who_is_logged_in_refunds(): void
    {
        $contract = $this->cancel($this->contract(received: 200));

        $this->post('/contracts/99999/refund', ['refund_method' => 'pix', 'refund_amount' => '200.00'])->assertNotFound();
        $this->put('/contracts/abc/cancellation-fee')->assertNotFound();

        auth()->logout();

        $this->refund($contract, '200.00')->assertRedirect('/login');
        $this->delete("/contracts/{$contract->id}/refund")->assertRedirect('/login');
        $this->put("/contracts/{$contract->id}/cancellation-fee", ['fee' => '10,00'])->assertRedirect('/login');

        $this->assertDatabaseEmpty('refunds');
        $this->assertSame('0.00', $contract->refresh()->cancellation_fee);
    }

    private function assertLastActivity(ActivityAction $action, string $description): void
    {
        $activity = Activity::latest('id')->first();

        $this->assertSame([$action, ActivityModule::Refunds, $description, 'Devolvido em 23/12/2026, Pix, por Maria Reis'], [$activity->action, $activity->module, $activity->description, $activity->details]);
    }

    private function refund(Contract $contract, string $amount): TestResponse
    {
        return $this->post("/contracts/{$contract->id}/refund", ['refund_method' => 'pix', 'refund_amount' => $amount]);
    }

    private function cancel(Contract $contract, float $fee = 0): Contract
    {
        $contract->update(['status' => ContractStatus::Canceled, 'cancellation_fee' => $fee]);

        return $contract;
    }

    /**
     * O botão que abre esta janela. O texto dele não serve, porque a própria janela pode ter um botão igual.
     */
    private function opens(string $window): string
    {
        return "\$dispatch('open-window', ".$this->window(['id' => $window]);
    }

    /**
     * @param  array<string, string>  $data
     */
    private function window(array $data): string
    {
        return Str::beforeLast(Js::from($data)->toHtml(), '}');
    }

    /**
     * Um contrato com um pagamento recebido, um pendente ou os dois.
     */
    private function contract(string $client = 'Ana Martins', float $received = 0, float $pending = 0, ?Trip $trip = null): Contract
    {
        $contract = Contract::factory()
            ->for(Client::factory()->state(['name' => $client]))
            ->for($trip ?? $this->trip)
            ->create(['price' => $received + $pending, 'status' => $pending > 0 ? ContractStatus::Pending : ContractStatus::Paid]);

        $contract->payments()->delete();

        foreach (array_filter([$received, $pending]) as $index => $amount) {
            $contract->payments()->create(['amount' => $amount, 'due_date' => '2026-12-28'])
                ->forceFill($index === 0 ? ['received_at' => now(), 'method' => 'pix'] : [])
                ->saveQuietly();
        }

        return $contract->refresh();
    }
}
