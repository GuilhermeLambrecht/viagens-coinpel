<?php

namespace Tests\Feature\Trips;

use App\Enums\ContractStatus;
use App\Enums\PaymentMethod;
use App\Enums\TripStatus;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\Trip;
use App\Models\TripCost;
use App\Models\User;
use App\Services\TripBalance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * As contas de uma viagem: o recebido é o que fica com a agência, e não o que passou por ela.
 */
class TripBalanceTest extends TestCase
{
    use RefreshDatabase;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-26 10:00');
        $this->actingAs(User::factory()->create());

        $this->trip = Trip::factory()->create(['departure_at' => '2026-12-28 15:00', 'arrival_at' => '2026-12-29 02:00']);
    }

    public function test_trip_without_any_movement(): void
    {
        $this->assertBalance('R$ 0,00', 'R$ 0,00', 'R$ 0,00', 'R$ 0,00');
    }

    public function test_profit_is_what_was_received_minus_the_costs(): void
    {
        $this->sell(received: [390, 95.5], pending: [40]);
        $this->sell(received: [1000]);
        $this->sell(pending: [100, 60.25]);
        $this->spend(800, 48.4);

        // O dinheiro de outra viagem não entra.
        $other = Trip::factory()->create(['departure_at' => '2024-05-10 08:00', 'arrival_at' => '2024-05-10 12:00']);
        Contract::factory()->for($other)->create(['price' => 5000, 'status' => ContractStatus::Paid]);
        TripCost::factory()->for($other)->create(['amount' => 7000]);

        $this->assertBalance('R$ 1.485,50', 'R$ 200,25', 'R$ 848,40', 'R$ 637,10');
    }

    public function test_loss_is_negative_and_in_red(): void
    {
        $this->sell(received: [100]);
        $this->spend(100);
        $this->assertBalance('R$ 100,00', 'R$ 0,00', 'R$ 100,00', 'R$ 0,00');

        $this->spend(1250.01);
        $this->assertBalance('R$ 100,00', 'R$ 0,00', 'R$ 1.350,01', '-R$ 1.250,01', isLoss: true);
    }

    public function test_cents_that_a_computer_adds_up_wrong_are_not_a_loss(): void
    {
        $this->sell(received: [0.3]);
        $this->spend(0.1);
        TripCost::factory()->create(['amount' => 0.2]);

        $balance = TripBalance::of(Trip::query()->withBalance()->get());

        $this->assertSame('R$ 0,00', $balance->profit());
        $this->assertFalse($balance->isLoss());
    }

    public function test_only_the_fee_of_who_gave_up_stays_with_the_agency(): void
    {
        $contract = $this->sell(received: [120], pending: [300]);

        $this->put("/contracts/{$contract->id}", ['status' => 'canceled', 'cancellation_fee' => 'R$ 20,00'])->assertSessionHasNoErrors();

        // O que ainda falta devolver já não conta como recebido, e o reembolso não muda mais nada.
        $this->assertBalance('R$ 20,00', 'R$ 0,00', 'R$ 0,00', 'R$ 20,00');
        $this->post("/contracts/{$contract->id}/refund", ['refund_method' => 'pix', 'refund_amount' => '100.00'])->assertSessionHas('success');
        $this->assertBalance('R$ 20,00', 'R$ 0,00', 'R$ 0,00', 'R$ 20,00');
    }

    public function test_fee_can_be_all_that_was_paid(): void
    {
        $contract = $this->sell(received: [120]);

        $this->put("/contracts/{$contract->id}", ['status' => 'canceled', 'cancellation_fee' => 'R$ 120,00'])->assertSessionHasNoErrors();

        $this->assertBalance('R$ 120,00', 'R$ 0,00', 'R$ 0,00', 'R$ 120,00');
    }

    public function test_canceled_trip_returns_everything_but_the_earlier_fees(): void
    {
        $gaveUp = $this->sell(received: [120]);
        $this->put("/contracts/{$gaveUp->id}", ['status' => 'canceled', 'cancellation_fee' => 'R$ 20,00'])->assertSessionHasNoErrors();
        $contract = $this->sell(received: [400], pending: [200]);
        $this->spend(150);

        $this->assertBalance('R$ 420,00', 'R$ 200,00', 'R$ 150,00', 'R$ 270,00');

        $this->trip->update(['status' => TripStatus::Canceled]);
        $this->assertBalance('R$ 20,00', 'R$ 0,00', 'R$ 150,00', '-R$ 130,00', isLoss: true);

        $this->post("/contracts/{$contract->id}/refund", ['refund_method' => 'pix', 'refund_amount' => '400.00'])->assertSessionHas('success');
        $this->assertBalance('R$ 20,00', 'R$ 0,00', 'R$ 150,00', '-R$ 130,00', isLoss: true);

        // Se ela voltar, quem já recebeu o dinheiro de volta está fora.
        $this->trip->update(['status' => TripStatus::InProgress]);
        $this->assertBalance('R$ 20,00', 'R$ 0,00', 'R$ 150,00', '-R$ 130,00', isLoss: true);
    }

    public function test_trip_that_comes_back_before_the_refund_has_the_money_again(): void
    {
        $this->sell(received: [400], pending: [200]);

        $this->trip->update(['status' => TripStatus::Canceled]);
        $this->assertBalance('R$ 0,00', 'R$ 0,00', 'R$ 0,00', 'R$ 0,00');

        $this->trip->update(['status' => TripStatus::InProgress]);
        $this->assertBalance('R$ 400,00', 'R$ 200,00', 'R$ 0,00', 'R$ 400,00');
    }

    public function test_receipt_undone_leaves_the_balance(): void
    {
        $contract = $this->sell(received: [400]);
        $contract->payments()->sole()->undoReceipt();

        $this->assertBalance('R$ 0,00', 'R$ 400,00', 'R$ 0,00', 'R$ 0,00');
    }

    /**
     * @param  list<float>  $received
     * @param  list<float>  $pending
     */
    private function sell(array $received = [], array $pending = []): Contract
    {
        $contract = Contract::factory()->for($this->trip)->create(['price' => array_sum([...$received, ...$pending])]);
        $contract->payments()->delete();

        foreach ([...$received, ...$pending] as $amount) {
            Payment::factory()->for($contract)->create(['amount' => $amount, 'due_date' => '2026-12-28']);
        }

        $contract->payments()->reorder('id')->take(count($received))->get()->each(fn (Payment $payment) => $payment->receive(PaymentMethod::Pix, User::first()));

        return $contract->refresh();
    }

    private function spend(float ...$amounts): void
    {
        foreach ($amounts as $amount) {
            TripCost::factory()->for($this->trip)->create(['amount' => $amount]);
        }
    }

    /**
     * Confere os cartões da viagem e, nas Estatísticas, os do ano e a linha do mês, que precisam contar a mesma história.
     */
    private function assertBalance(string $received, string $toReceive, string $costs, string $profit, bool $isLoss = false): void
    {
        $cards = ['Recebido' => $received, 'Falta receber' => $toReceive, 'Custos' => $costs, 'Lucro' => $profit];

        foreach (["/trips/{$this->trip->id}/costs", '/statistics'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();

            preg_match_all('#<dt[^>]*>(.*?)</dt>\s*<dd[^>]*>\s*<span class="([^"]*)">(.*?)</span>#s', $html, $matches, PREG_SET_ORDER);
            $found = collect($matches)->mapWithKeys(fn (array $match) => [trim(strip_tags($match[1])) => $match]);

            $this->assertSame($cards, $found->only(array_keys($cards))->map(fn (array $match) => $match[3])->all(), $page);
            $this->assertSame($isLoss, str_contains($found['Lucro'][2], 'text-error'), $page);
        }

        preg_match('#<tr[^>]*>(?:(?!</tr>).)*Dezembro.*?</tr>#s', $html, $row);
        preg_match_all('#<td class="([^"]*)">(.*?)</td>#s', $row[0], $cells);

        $this->assertSame([$received, $costs, $profit], $cells[2]);
        $this->assertSame($isLoss, str_contains($cells[1][2], 'text-error'));
    }
}
