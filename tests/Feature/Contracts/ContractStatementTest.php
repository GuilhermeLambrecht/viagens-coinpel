<?php

namespace Tests\Feature\Contracts;

use App\Enums\ContractStatus;
use App\Enums\PackageItem;
use App\Enums\TripStatus;
use App\Models\Activity;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\ContractStatement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * O comprovante mostra ao cliente o que ele comprou, o que já pagou e o que falta.
 */
class ContractStatementTest extends TestCase
{
    use RefreshDatabase;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->actingAs(User::factory()->create(['name' => 'Maria Reis']));

        $this->trip = Trip::factory()->for(Vehicle::factory()->state(['prefix' => 202, 'plate' => 'IVS2622']))->create([
            'name' => 'ChocoFest', 'origin' => 'Pelotas', 'destination' => 'Gramado', 'departure_at' => '2026-12-28 15:00', 'arrival_at' => '2026-12-28 22:00',
        ]);
    }

    public function test_statement_shows_the_client_the_trip_and_the_purchase(): void
    {
        $package = Package::factory()->for($this->trip)->create(['name' => 'ChocoFest com hotel', 'items' => [PackageItem::Lodging, PackageItem::Tickets]]);
        $contract = $this->contract(received: [390], contract: ['package_id' => $package->id, 'seller_id' => User::factory()->create(['name' => 'João Lima'])->id]);

        $this->statement($contract)->assertOk()->assertSeeTextInOrder([
            'Comprovante de compra',
            'Cliente:', 'Ana Martins', 'CPF:', '048.247.100-06',
            'Viagem:', 'ChocoFest', 'Rota:', 'Pelotas para Gramado',
            'Saída:', '28/12/2026 15:00', 'Chegada:', '28/12/2026 22:00', 'Veículo:', '202, placa IVS-2622',
            'Comprou:', 'ChocoFest com hotel', 'Data da venda:', '23/12/2026', 'Vendido por:', 'João Lima',
            'Inclui:', 'Hospedagem, Ingressos',
            'Emitido em 23/12/2026 às 10:00. Não é documento fiscal.',
        ]);
    }

    public function test_single_ticket_sold_before_the_sellers_were_kept(): void
    {
        $this->statement($this->contract(pending: [40]))
            ->assertSeeTextInOrder(['Comprou:', 'Passagem avulsa', 'Vendido por:', 'Não informado'])
            ->assertDontSeeText('Inclui:');
    }

    public function test_what_was_paid_and_what_is_left(): void
    {
        $contract = $this->contract(received: [200], pending: [150.25, 150.25], contract: ['discount' => 89.5]);
        $contract->payments()->pending()->first()->update(['due_date' => '2026-12-20']);

        $this->statement($contract)
            ->assertSeeTextInOrder(['20/12/2026', 'Atrasado', 'R$ 150,25', '23/12/2026', 'Pago em 23/12/2026, Pix', 'R$ 200,00', '28/12/2026', 'A pagar', 'R$ 150,25'])
            ->assertDontSeeText('Contrato cancelado');

        $this->assertSame([
            'Preço' => 'R$ 590,00',
            'Desconto' => 'R$ 89,50',
            'Total' => 'R$ 500,50',
            'Já pago' => 'R$ 200,00',
            'Falta pagar' => 'R$ 300,50',
        ], $this->lines($contract));
    }

    public function test_paid_contract_has_nothing_left(): void
    {
        $contract = $this->contract(received: [33.34, 33.33, 33.33]);

        $this->assertSame(['Total' => 'R$ 100,00', 'Já pago' => 'R$ 100,00', 'Falta pagar' => 'R$ 0,00'], $this->lines($contract));
        $this->statement($contract)->assertDontSeeText('A pagar')->assertDontSeeText('Desconto');
    }

    public function test_free_ticket_has_no_payments(): void
    {
        $contract = $this->contract();

        $this->statement($contract)->assertOk()->assertDontSeeText('Pagamentos');
        $this->assertSame(['Total' => 'R$ 0,00', 'Já pago' => 'R$ 0,00', 'Falta pagar' => 'R$ 0,00'], $this->lines($contract));
    }

    /**
     * Contratos de antes dos pagamentos não dizem como foram pagos.
     */
    public function test_old_payment_without_a_method(): void
    {
        $contract = $this->contract(received: [40]);
        $contract->payments()->update(['method' => null]);

        $this->assertStringContainsString('Pago em 23/12/2026', $this->statement($contract)->assertOk()->getContent());
        $this->statement($contract)->assertDontSeeText('Pago em 23/12/2026,');
    }

    public function test_client_who_gave_up_sees_the_fee_and_what_comes_back(): void
    {
        $contract = $this->contract(received: [200], pending: [100], contract: ['status' => ContractStatus::Canceled, 'cancellation_fee' => 45.5]);

        $this->statement($contract)
            ->assertSeeText('Contrato cancelado.')
            ->assertDontSeeText('A pagar')
            ->assertDontSeeText('Falta pagar');

        $this->assertSame(['Total' => 'R$ 300,00', 'Já pago' => 'R$ 200,00', 'Multa' => 'R$ 45,50', 'Falta devolver' => 'R$ 154,50'], $this->lines($contract));

        $this->travelTo('2026-12-24 09:00');
        Refund::factory()->for($contract)->create(['amount' => 154.5]);

        $this->assertSame(['Total' => 'R$ 300,00', 'Já pago' => 'R$ 200,00', 'Multa' => 'R$ 45,50', 'Devolvido em 24/12/2026, Pix' => 'R$ 154,50'], $this->lines($contract));
    }

    public function test_trip_canceled_by_the_agency_gives_everything_back(): void
    {
        $contract = $this->contract(received: [200], pending: [100]);
        $this->trip->update(['status' => TripStatus::Canceled]);

        $this->statement($contract)->assertSeeText('Viagem cancelada pela agência.')->assertDontSeeText('Contrato cancelado.')->assertDontSeeText('A pagar');
        $this->assertSame(['Total' => 'R$ 300,00', 'Já pago' => 'R$ 200,00', 'Multa' => 'R$ 0,00', 'Falta devolver' => 'R$ 200,00'], $this->lines($contract));
    }

    public function test_fee_that_takes_everything_leaves_nothing_to_give_back(): void
    {
        $contract = $this->contract(received: [200], contract: ['status' => ContractStatus::Canceled, 'cancellation_fee' => 200]);

        $this->assertSame(['Total' => 'R$ 200,00', 'Já pago' => 'R$ 200,00', 'Multa' => 'R$ 200,00', 'Nada a devolver' => 'R$ 0,00'], $this->lines($contract));
    }

    /**
     * O contrato não guarda quem cancelou, então o comprovante não pode dizer que foi o cliente nem a agência.
     */
    public function test_contract_canceled_before_or_after_the_trip_does_not_blame_anyone(): void
    {
        $gaveUp = $this->contract(received: [200], contract: ['status' => ContractStatus::Canceled, 'cancellation_fee' => 30]);
        $this->trip->update(['status' => TripStatus::Canceled]);
        $this->statement($gaveUp)->assertSeeText('Contrato cancelado.')->assertDontSeeText('pela agência');

        // A agência cancelou, devolveu o dinheiro e depois reabriu a viagem.
        $this->post("/contracts/{$gaveUp->id}/refund", ['refund_method' => 'pix', 'refund_amount' => '170.00'])->assertSessionHas('success');
        $this->trip->update(['status' => TripStatus::InProgress]);
        $this->statement($gaveUp)->assertSeeText('Contrato cancelado.')->assertSeeText('Devolvido em 23/12/2026, Pix')->assertDontSeeText('pela agência');
    }

    public function test_canceled_without_any_payment_has_nothing_to_settle(): void
    {
        $contract = $this->contract(pending: [100], contract: ['status' => ContractStatus::Canceled]);

        $this->statement($contract)->assertSeeText('Contrato cancelado.')->assertDontSeeText('Pagamentos');
        $this->assertSame(['Total' => 'R$ 100,00', 'Já pago' => 'R$ 0,00'], $this->lines($contract));
    }

    #[TestWith(['search=ana&status=paid&page=2', '/contracts?search=ana&status=paid&page=2'])]
    #[TestWith(['', '/contracts'])]
    #[TestWith(['passengers_of[trip]=7&passengers_of[search]=choco', '/trips/7/passengers?search=choco'])]
    #[TestWith(['passengers_of=1', '/contracts?passengers_of=1'])]
    public function test_back_button_returns_to_where_the_person_was(string $query, string $url): void
    {
        $contract = $this->contract(pending: [40]);

        $this->get("/contracts/{$contract->id}/statement?{$query}")->assertOk()->assertSee('href="'.e(url($url)).'"', false);
    }

    public function test_list_and_drawer_open_the_statement(): void
    {
        $contract = $this->contract(pending: [40]);
        $link = 'href="'.e(url("/contracts/{$contract->id}/statement?search=ana")).'"';

        $this->assertSame(1, substr_count($this->get('/contracts?search=ana')->getContent(), $link));
        $this->assertSame(2, substr_count($this->get("/contracts/{$contract->id}/edit?search=ana")->getContent(), $link));
    }

    public function test_names_are_shown_as_text(): void
    {
        $contract = $this->contract(pending: [40]);
        $contract->client->update(['name' => '<script>alert(1)</script>']);

        $this->statement($contract)->assertDontSee('<script>alert(1)</script>', false)->assertSee('<script>alert(1)</script>');
    }

    public function test_opening_the_statement_changes_nothing(): void
    {
        $contract = $this->contract(received: [20], pending: [20]);
        $updatedAt = $contract->refresh()->updated_at;
        $activities = Activity::count();

        $this->travel(1)->hours();
        $this->statement($contract);

        $this->assertEquals($updatedAt, $contract->refresh()->updated_at);
        $this->assertSame($activities, Activity::count());
    }

    public function test_only_who_is_logged_in_sees_an_existing_contract(): void
    {
        $contract = $this->contract(pending: [40]);

        $this->get('/contracts/999999/statement')->assertNotFound();
        $this->get('/contracts/abc/statement')->assertNotFound();

        auth()->logout();
        $this->statement($contract)->assertRedirect('/login');
    }

    private function statement(Contract $contract): TestResponse
    {
        return $this->get("/contracts/{$contract->id}/statement");
    }

    /**
     * @return array<string, string>
     */
    private function lines(Contract $contract): array
    {
        return (new ContractStatement($contract->fresh()))->lines();
    }

    /**
     * O preço é a soma dos pagamentos. Os que faltam vencem no dia da saída.
     *
     * @param  list<float>  $received
     * @param  list<float>  $pending
     * @param  array<string, mixed>  $contract
     */
    private function contract(array $received = [], array $pending = [], array $contract = []): Contract
    {
        // Sem preço, a factory não cria o pagamento único.
        $sale = Contract::factory()
            ->for($this->trip)
            ->for(Client::factory()->state(['name' => 'Ana Martins', 'cpf' => '04824710006']))
            ->create(['price' => 0, 'status' => $pending ? ContractStatus::Pending : ContractStatus::Paid, ...$contract]);

        $sale->updateQuietly(['price' => array_sum([...$received, ...$pending])]);

        foreach ($received as $amount) {
            Payment::factory()->received()->createQuietly(['contract_id' => $sale->id, 'amount' => $amount, 'due_date' => today()]);
        }

        foreach ($pending as $amount) {
            Payment::factory()->createQuietly(['contract_id' => $sale->id, 'amount' => $amount, 'due_date' => $this->trip->departure_at]);
        }

        return $sale;
    }
}
