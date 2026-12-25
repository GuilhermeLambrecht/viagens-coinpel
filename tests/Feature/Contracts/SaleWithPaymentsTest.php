<?php

namespace Tests\Feature\Contracts;

use App\Enums\ActivityAction;
use App\Enums\ContractStatus;
use App\Enums\PaymentMethod;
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
use RuntimeException;
use Tests\TestCase;

/**
 * Como a venda é dividida: desconto, entrada e parcelas.
 */
class SaleWithPaymentsTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->seller = User::factory()->create(['name' => 'Maria Reis']);
        $this->actingAs($this->seller);

        $this->trip = Trip::factory()->create(['name' => 'ChocoFest', 'departure_at' => '2027-04-10 08:00', 'arrival_at' => '2027-04-10 14:00', 'ticket_price' => 390]);
    }

    public function test_sale_is_divided_into_a_down_payment_and_installments(): void
    {
        $contract = $this->sell(['discount' => 'R$ 40,00', 'down_payment' => 'R$ 100,00', 'down_payment_method' => 'pix', 'due_dates' => ['2027-01-23', '2027-02-23']]);

        $this->assertSame(['350.00', '40.00', ContractStatus::Pending], [$contract->price, $contract->discount, $contract->status]);
        $this->assertSame([['100.00', '2026-12-23', true], ['125.00', '2027-01-23', false], ['125.00', '2027-02-23', false]], $this->payments($contract));

        $downPayment = $contract->payments()->first();

        $this->assertSame([PaymentMethod::Pix, '2026-12-23 10:00:00'], [$downPayment->method, $downPayment->received_at->toDateTimeString()]);
        $this->assertTrue($downPayment->receiver->is($this->seller));
    }

    public function test_sale_paid_at_once_is_already_paid(): void
    {
        $contract = $this->sell(['down_payment' => '390,00', 'down_payment_method' => 'card', 'due_dates' => null]);

        $this->assertSame(ContractStatus::Paid, $contract->status);
        $this->assertSame([['390.00', '2026-12-23', true]], $this->payments($contract));
    }

    public function test_sale_without_a_down_payment_waits_for_everything(): void
    {
        $contract = $this->sell(['due_dates' => ['2027-04-10']]);

        $this->assertSame(ContractStatus::Pending, $contract->status);
        $this->assertSame([['390.00', '2027-04-10', false]], $this->payments($contract));
    }

    public function test_free_sale_has_nothing_to_receive(): void
    {
        $contract = $this->sell(['discount' => '390,00', 'due_dates' => null]);

        $this->assertSame(['0.00', '390.00', ContractStatus::Paid], [$contract->price, $contract->discount, $contract->status]);
        $this->assertSame([], $this->payments($contract));
    }

    #[TestWith([100, null, null, 3, ['33.34', '33.33', '33.33']])]
    #[TestWith([100, '0,01', null, 3, ['33.33', '33.33', '33.33']])]
    #[TestWith([1250.55, '0,10', '250,40', 7, ['142.87', '142.87', '142.87', '142.86', '142.86', '142.86', '142.86']])]
    #[TestWith([1.15, null, null, 1, ['1.15']])]
    #[TestWith([0.03, null, null, 3, ['0.01', '0.01', '0.01']])]
    #[TestWith([99999.99, null, null, 12, ['8333.34', '8333.34', '8333.34', '8333.33', '8333.33', '8333.33', '8333.33', '8333.33', '8333.33', '8333.33', '8333.33', '8333.33']])]
    public function test_payments_always_add_up_to_the_contract(float $price, ?string $discount, ?string $downPayment, int $count, array $installments): void
    {
        $this->trip->update(['ticket_price' => $price]);

        $contract = $this->sell(['discount' => $discount, 'down_payment' => $downPayment, 'down_payment_method' => 'cash', 'due_dates' => array_fill(0, $count, '2027-01-23')]);

        $this->assertSame($installments, $contract->payments()->pending()->orderBy('id')->pluck('amount')->all());
        $this->assertSame($contract->price, number_format($contract->payments()->sum('amount'), 2, '.', ''));
        $this->assertSame(number_format($price, 2, '.', ''), number_format($contract->price + $contract->discount, 2, '.', ''));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[TestWith([['discount' => '390,01'], 'discount', 'O desconto não pode passar do preço, R$ 390,00.'])]
    #[TestWith([['discount' => 'abc'], 'discount', 'Informe um valor como R$ 40,00.'])]
    #[TestWith([['discount' => '-10,00'], 'discount', 'Informe um valor como R$ 40,00.'])]
    #[TestWith([['discount' => '40,00', 'down_payment' => '350,01', 'down_payment_method' => 'pix'], 'down_payment', 'A entrada não pode passar do total, R$ 350,00.'])]
    #[TestWith([['down_payment' => '100,00'], 'down_payment_method', 'Escolha como a entrada foi paga.'])]
    #[TestWith([['down_payment' => '390,00', 'due_dates' => null], 'down_payment_method', 'Escolha como a entrada foi paga.'])]
    #[TestWith([['down_payment' => '100,00', 'down_payment_method' => 'cheque'], 'down_payment_method', 'Escolha uma opção válida no campo forma de pagamento.'])]
    #[TestWith([['due_dates' => null], 'due_dates', 'Informe quando o cliente paga o que falta.'])]
    #[TestWith([['due_dates' => []], 'due_dates', 'Informe quando o cliente paga o que falta.'])]
    #[TestWith([['due_dates' => ['2026-12-22']], 'due_dates', 'Cada parcela vence entre hoje e o dia da saída, 10/04/2027.'])]
    #[TestWith([['due_dates' => ['2027-01-23', '2027-04-11']], 'due_dates', 'Cada parcela vence entre hoje e o dia da saída, 10/04/2027.'])]
    #[TestWith([['due_dates' => ['2027-01-23', '']], 'due_dates.1', 'Informe o vencimento de cada parcela.'])]
    #[TestWith([['due_dates' => ['23/01/2027']], 'due_dates.0', 'Informe o vencimento de cada parcela.'])]
    #[TestWith([['due_dates' => ['2027-1-23']], 'due_dates.0', 'Informe o vencimento de cada parcela.'])]
    #[TestWith([['due_dates' => 'abc'], 'due_dates', 'Informe o vencimento de cada parcela.'])]
    #[TestWith([['discount' => '389,99', 'due_dates' => ['2027-01-23', '2027-02-23']], 'due_dates', 'O que falta é pouco para tantas parcelas.'])]
    public function test_sale_that_does_not_add_up_is_refused(array $data, string $field, string $message): void
    {
        $this->post('/contracts', $this->validData($data))->assertSessionHasErrors($field);

        $this->assertStringStartsWith($message, session('errors')->first($field));
        $this->assertCount(1, session('errors')->all());
        $this->assertDatabaseEmpty('contracts');
        $this->assertDatabaseEmpty('payments');
    }

    public function test_there_are_at_most_twelve_installments(): void
    {
        $this->post('/contracts', $this->validData(['due_dates' => array_fill(0, 13, '2027-01-23')]))->assertSessionHasErrors('due_dates');

        $this->assertSame(12, $this->sell(['due_dates' => array_fill(0, 12, '2027-01-23')])->payments()->count());
    }

    public function test_installment_can_be_due_today_or_on_the_day_of_the_departure(): void
    {
        $contract = $this->sell(['due_dates' => ['2026-12-23', '2027-04-10']]);

        $this->assertSame([['195.00', '2026-12-23', false], ['195.00', '2027-04-10', false]], $this->payments($contract));
    }

    public function test_log_has_one_line_for_the_sale_and_one_for_the_money(): void
    {
        $data = $this->validData(['down_payment' => '100,00', 'down_payment_method' => 'pix', 'due_dates' => ['2027-01-23', '2027-02-23']]);
        Client::sole()->update(['name' => 'Ana Martins']);
        $before = Activity::count();

        $this->post('/contracts', $data)->assertSessionHasNoErrors();

        $this->assertSame([
            [ActivityAction::Created, 'Cadastrou o contrato de Ana Martins na viagem ChocoFest'],
            [ActivityAction::Received, 'Recebeu o pagamento de R$ 100,00 de Ana Martins na viagem ChocoFest'],
        ], Activity::query()->orderBy('id')->skip($before)->take(9)->get()->map(fn (Activity $activity) => [$activity->action, $activity->description])->all());
    }

    public function test_nothing_is_saved_when_a_payment_fails(): void
    {
        Payment::saving(fn () => throw new RuntimeException('Falha no recebimento.'));

        $this->post('/contracts', $this->validData(['down_payment' => '100,00', 'down_payment_method' => 'pix']))->assertServerError();

        $this->assertDatabaseEmpty('contracts');
        $this->assertDatabaseEmpty('payments');
    }

    public function test_page_receives_what_it_needs_to_divide_the_price(): void
    {
        $this->get('/contracts/create')->assertOk()
            ->assertSee($this->encoded(['price' => 39000, 'lastDay' => '2027-04-10']), false)
            ->assertSee($this->encoded(['today' => '2026-12-23', 'discount' => '', 'downPayment' => '', 'dueDates' => []]), false);
    }

    public function test_payments_come_back_after_an_error(): void
    {
        $data = $this->validData(['client_id' => '', 'discount' => 'R$ 40,00', 'down_payment' => 'R$ 100,00', 'down_payment_method' => 'card', 'due_dates' => ['2027-01-20', '2027-03-05']]);

        $this->from('/contracts/create')->followingRedirects()->post('/contracts', $data)
            ->assertSee($this->encoded(['discount' => 'R$ 40,00', 'downPayment' => 'R$ 100,00', 'dueDates' => ['2027-01-20', '2027-03-05']]), false)
            ->assertSee('<option value="card" selected>', false);
    }

    public function test_installment_without_a_date_does_not_disappear_after_an_error(): void
    {
        $this->from('/contracts/create')->followingRedirects()->post('/contracts', $this->validData(['due_dates' => ['2027-01-20', '', '2027-03-05']]))
            ->assertSee($this->encoded(['dueDates' => ['2027-01-20', null, '2027-03-05']]), false);
    }

    public function test_drawer_shows_the_discount_only_when_there_is_one(): void
    {
        $with = $this->sell(['discount' => '40,00']);
        $without = $this->sell();

        $this->get("/contracts/{$with->id}/edit")->assertSeeInOrder(['Valor:', 'R$ 350,00, com R$ 40,00 de desconto', 'Data da venda:']);
        $this->get("/contracts/{$without->id}/edit")->assertSee('R$ 390,00')->assertDontSee('de desconto');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function sell(array $overrides = []): Contract
    {
        $this->post('/contracts', $this->validData($overrides))->assertSessionHasNoErrors()->assertRedirect('/contracts');

        return Contract::query()->orderByDesc('id')->first();
    }

    /**
     * Uma passagem avulsa, para um cliente novo, em uma parcela.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return ['client_id' => Client::factory()->create()->id, 'purchase' => $this->trip->id, 'due_dates' => ['2027-01-23'], ...$overrides];
    }

    /**
     * O valor, o vencimento e se já foi recebido.
     *
     * @return list<array{string, string, bool}>
     */
    private function payments(Contract $contract): array
    {
        return $contract->payments()->get()->map(fn (Payment $payment) => [$payment->amount, $payment->due_date->toDateString(), $payment->isReceived()])->all();
    }

    /**
     * Como estes dados aparecem no meio dos que a página entrega ao JavaScript.
     *
     * @param  array<string, mixed>  $data
     */
    private function encoded(array $data): string
    {
        return Str::between(Js::from($data)->toHtml(), '{', "}'");
    }
}
