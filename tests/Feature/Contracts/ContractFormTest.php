<?php

namespace Tests\Feature\Contracts;

use App\Enums\ContractStatus;
use App\Enums\PackageItem;
use App\Enums\TripStatus;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Package;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\SeatSale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ContractFormTest extends TestCase
{
    use RefreshDatabase;

    private const NOT_FOR_SALE = 'Esta opção não está mais à venda. Escolha outra.';

    private User $seller;

    private Client $client;

    private Trip $trip;

    private Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->seller = User::factory()->create(['name' => 'Maria Reis']);
        $this->actingAs($this->seller);

        $this->client = Client::factory()->create(['name' => 'Ana Paula Martins', 'cpf' => '11122233396']);
        $this->trip = $this->tripLeavingAt('2026-12-28 08:00', ['name' => 'ChocoFest', 'origin' => 'Pelotas', 'destination' => 'Gramado', 'ticket_price' => 40]);
        $this->package = Package::factory()->for($this->trip)->create(['name' => 'ChocoFest com hotel', 'price' => 390, 'items' => [PackageItem::Lodging, PackageItem::Tickets]]);
    }

    public function test_package_is_sold_for_its_price(): void
    {
        $this->post('/contracts', $this->validData())
            ->assertRedirect('/contracts')
            ->assertSessionHas('success', 'Contrato cadastrado.');

        $contract = Contract::sole();

        $this->assertTrue($contract->client->is($this->client));
        $this->assertTrue($contract->trip->is($this->trip));
        $this->assertTrue($contract->package->is($this->package));
        $this->assertSame('390.00', $contract->price);
        $this->assertSame(ContractStatus::Pending, $contract->status);
    }

    public function test_single_ticket_is_sold_for_the_price_of_the_trip(): void
    {
        $this->post('/contracts', $this->validData(['purchase' => $this->trip->id]))->assertSessionHasNoErrors();

        $contract = Contract::sole();

        $this->assertTrue($contract->trip->is($this->trip));
        $this->assertNull($contract->package);
        $this->assertSame('40.00', $contract->price);
    }

    public function test_contract_keeps_the_price_of_the_day_of_the_sale(): void
    {
        $this->post('/contracts', $this->validData());
        $this->package->update(['price' => 500]);

        $this->get('/contracts')->assertSee('R$ 390,00')->assertDontSee('R$ 500,00');
    }

    public function test_all_fields_are_required(): void
    {
        $this->post('/contracts')->assertSessionHasErrors(['client_id', 'purchase']);
    }

    #[TestWith(['client_id', '999999'])]
    #[TestWith(['purchase', 'abc'])]
    #[TestWith(['purchase', '5-'])]
    #[TestWith(['purchase', ['5']])]
    public function test_invalid_values_are_rejected(string $field, mixed $value): void
    {
        $this->post('/contracts', $this->validData([$field => $value]))->assertSessionHasErrors($field);

        $this->assertDatabaseEmpty('contracts');
    }

    #[TestWith(['2026-12-28 08:00', TripStatus::Canceled])]
    #[TestWith(['2026-12-28 08:00', TripStatus::Completed])]
    #[TestWith(['2026-12-23 09:59', TripStatus::InProgress])]
    public function test_only_trips_that_will_still_happen_are_for_sale(string $departure, TripStatus $status): void
    {
        $package = Package::factory()
            ->for($this->tripLeavingAt($departure, ['name' => 'Fenadoce', 'status' => $status]))
            ->create();

        $this->get('/contracts/create')->assertDontSee('Fenadoce');

        foreach ([$package->trip_id, "{$package->trip_id}-{$package->id}"] as $purchase) {
            $this->post('/contracts', $this->validData(['purchase' => $purchase]))->assertSessionHasErrors(['purchase' => self::NOT_FOR_SALE]);
        }
    }

    public function test_package_of_another_trip_is_rejected(): void
    {
        foreach ([Package::factory()->create()->id, 0] as $id) {
            $this->post('/contracts', $this->validData(['purchase' => "{$this->trip->id}-{$id}"]))->assertSessionHasErrors(['purchase' => self::NOT_FOR_SALE]);
        }
    }

    public function test_form_lists_what_is_for_sale_in_each_trip(): void
    {
        $this->tripLeavingAt('2026-12-24 08:00', ['name' => 'Natal Luz', 'ticket_price' => 55]);
        Package::factory()->for($this->trip)->create(['name' => 'ChocoFest básico', 'price' => 95]);

        $this->get('/contracts/create')->assertSeeInOrder([
            'label="Natal Luz - 24/12/2026 08:00, veículo ', 'Passagem avulsa - R$ 55,00',
            'label="ChocoFest - 28/12/2026 08:00, veículo ', 'Passagem avulsa - R$ 40,00', 'ChocoFest básico - R$ 95,00', 'ChocoFest com hotel - R$ 390,00',
        ], false);
    }

    public function test_trips_with_the_same_name_and_time_can_be_told_apart(): void
    {
        $this->trip->vehicle->update(['prefix' => 202, 'capacity' => 46]);
        $this->tripLeavingAt('2026-12-28 08:00', ['name' => 'ChocoFest', 'vehicle_id' => Vehicle::factory()->create(['prefix' => 203, 'capacity' => 40])]);

        $this->get('/contracts/create')
            ->assertSee('label="ChocoFest - 28/12/2026 08:00, veículo 202 (46 lugares livres)"', false)
            ->assertSee('label="ChocoFest - 28/12/2026 08:00, veículo 203 (40 lugares livres)"', false);
    }

    public function test_form_does_not_ask_the_database_again_for_each_trip(): void
    {
        $queries = function (): int {
            DB::flushQueryLog();
            $this->get('/contracts/create')->assertOk();

            return count(DB::getQueryLog());
        };

        DB::enableQueryLog();
        $withOneTrip = $queries();

        Package::factory()->count(3)->create();

        $this->assertSame($withOneTrip, $queries());
    }

    public function test_form_explains_when_there_is_nothing_to_choose(): void
    {
        $this->trip->update(['status' => TripStatus::Canceled]);

        $this->get('/contracts/create')->assertSee('Nenhuma viagem disponível');
    }

    public function test_client_cannot_buy_the_same_trip_twice(): void
    {
        $contract = Contract::factory()->for($this->client)->for($this->trip)->create();

        $this->post('/contracts', $this->validData())
            ->assertSessionHasErrors(['client_id' => 'Este cliente já tem outro contrato nesta viagem.']);

        $contract->update(['status' => ContractStatus::Canceled]);

        $this->post('/contracts', $this->validData())->assertSessionHasNoErrors();
        $this->assertSame(2, $this->client->contracts()->count());
    }

    public function test_client_can_buy_another_trip(): void
    {
        Contract::factory()->for($this->client)->create();

        $this->post('/contracts', $this->validData())->assertSessionHasNoErrors();
    }

    public function test_after_the_sale_the_contract_can_only_be_canceled(): void
    {
        $contract = Contract::factory()->for($this->client)->for($this->trip)->create(['price' => 40]);

        $this->put("/contracts/{$contract->id}", ['status' => 'paid'])
            ->assertSessionHasErrors(['status' => 'A situação muda sozinha quando os pagamentos são recebidos. Aqui, só dá para cancelar.']);

        $this->put("/contracts/{$contract->id}?status=pending&page=2", $this->validData(['status' => 'canceled', 'client_id' => Client::factory()->create()->id, 'price' => 1, 'discount' => '10,00']))
            ->assertRedirect('/contracts?status=pending&page=2')
            ->assertSessionHas('success', 'Contrato atualizado.');

        $contract->refresh();

        $this->assertSame(ContractStatus::Canceled, $contract->status);
        $this->assertTrue($contract->client->is($this->client));
        $this->assertNull($contract->package);
        $this->assertSame(['40.00', '0.00'], [$contract->price, $contract->discount]);
    }

    public function test_contract_keeps_who_sold_it(): void
    {
        $other = User::factory()->create(['name' => 'João Lima']);

        $this->post('/contracts', $this->validData(['seller_id' => $other->id]))->assertSessionHasNoErrors();

        $contract = Contract::sole();
        $this->assertTrue($contract->seller->is($this->seller));

        $this->actingAs($other)->put("/contracts/{$contract->id}", ['status' => 'canceled', 'seller_id' => $other->id])->assertSessionHasNoErrors();

        $this->assertSame(ContractStatus::Canceled, $contract->refresh()->status);
        $this->assertTrue($contract->seller->is($this->seller));
        $this->get("/contracts/{$contract->id}/edit")->assertSeeInOrder(['Vendido por:', 'Maria Reis', 'Situação:']);
    }

    public function test_old_contract_without_a_seller_can_still_be_edited(): void
    {
        $contract = Contract::factory()->create(['seller_id' => null]);

        $this->get("/contracts/{$contract->id}/edit")->assertSeeInOrder(['Vendido por:', 'Não informado']);
        $this->put("/contracts/{$contract->id}", ['status' => 'canceled'])->assertSessionHasNoErrors();

        $this->assertNull($contract->refresh()->seller);
    }

    public function test_drawer_shows_what_was_sold(): void
    {
        $contract = Contract::factory()->for($this->client)->for($this->trip)->for($this->package)->create(['price' => 390, 'status' => ContractStatus::Paid]);

        $this->get("/contracts/{$contract->id}/edit")->assertOk()
            ->assertSeeInOrder(['role="dialog"', 'Ana Paula Martins', 'ChocoFest', '28/12/2026 08:00', 'ChocoFest com hotel', 'Hospedagem', 'R$ 390,00', '23/12/2026'], false)
            ->assertSee('<option value="paid" selected>Pago</option>', false)
            ->assertDontSee('name="purchase"', false);
    }

    public function test_canceled_contract_is_never_reopened(): void
    {
        $canceled = Contract::factory()->for($this->client)->for($this->trip)->create(['status' => ContractStatus::Canceled]);

        foreach (['pending', 'paid'] as $status) {
            $this->put("/contracts/{$canceled->id}", ['status' => $status])
                ->assertSessionHasErrors(['status' => 'Um contrato cancelado não pode ser reaberto. Faça uma nova venda.']);
        }

        $this->assertSame(ContractStatus::Canceled, $canceled->refresh()->status);

        $this->get("/contracts/{$canceled->id}/edit")
            ->assertSee('Este contrato foi cancelado e não pode ser reaberto.')
            ->assertDontSee('Salvar alterações');
    }

    public function test_client_who_canceled_can_buy_again(): void
    {
        Contract::factory()->for($this->client)->for($this->trip)->create(['status' => ContractStatus::Canceled]);

        $this->post('/contracts', $this->validData())->assertSessionHasNoErrors();
    }

    #[TestWith(['canceled'])]
    #[TestWith(['paid'])]
    public function test_status_of_a_new_sale_comes_from_the_payments(string $status): void
    {
        $this->post('/contracts', $this->validData(['status' => $status]))->assertSessionHasNoErrors();

        $this->assertSame(ContractStatus::Pending, Contract::sole()->status);
    }

    #[TestWith([['ticket_price' => 80], 'Valor: R$ 80,00'])]
    #[TestWith([['departure_at' => '2026-12-28 09:30'], 'Saída: 28/12/2026 09:30'])]
    #[TestWith([['arrival_at' => '2026-12-28 16:00'], 'Chegada: 28/12/2026 16:00'])]
    #[TestWith([['origin' => 'Rio Grande'], 'Rota: Rio Grande para Gramado'])]
    #[TestWith([['destination' => 'Canela', 'ticket_price' => 55], 'Rota: Pelotas para Canela; Valor: R$ 55,00'])]
    public function test_sale_stops_when_the_trip_changed_meanwhile(array $changes, string $message): void
    {
        $data = $this->validData(['purchase' => $this->trip->id, 'seen' => $this->seen(['Valor' => 'R$ 40,00'])]);

        $this->trip->update($changes);

        $this->post('/contracts', $data)->assertSessionHasErrors(['purchase' => "Mudou durante a venda: {$message}. Confira com o cliente e salve de novo."]);
        $this->assertDatabaseEmpty('contracts');

        $this->post('/contracts', [...$data, 'seen' => SeatSale::find($this->trip->id)->offer()])->assertSessionHasNoErrors();
    }

    public function test_sale_stops_when_the_package_changed_meanwhile(): void
    {
        $this->package->update(['price' => 420, 'items' => [PackageItem::Lodging]]);

        $this->post('/contracts', $this->validData(['seen' => $this->seen(['Inclui' => 'Hospedagem, Ingressos', 'Valor' => 'R$ 390,00'])]))
            ->assertSessionHasErrors(['purchase' => 'Mudou durante a venda: Inclui: Hospedagem; Valor: R$ 420,00. Confira com o cliente e salve de novo.']);
    }

    public function test_change_is_shown_together_with_other_errors(): void
    {
        $data = $this->validData(['purchase' => $this->trip->id, 'client_id' => '', 'seen' => $this->seen(['Valor' => 'R$ 40,00'])]);

        $this->post('/contracts', $data)->assertSessionHasErrors('client_id')->assertSessionDoesntHaveErrors('purchase');

        // Sem este aviso, a página voltaria já com o valor novo, e ninguém perceberia.
        $this->trip->update(['ticket_price' => 80]);

        $this->post('/contracts', $data)->assertSessionHasErrors(['client_id', 'purchase']);
    }

    #[TestWith(['abc'])]
    #[TestWith([[]])]
    #[TestWith([['Valor' => ['R$ 40,00']]])]
    public function test_offer_that_was_not_sent_by_the_screen_is_refused(mixed $seen): void
    {
        $this->post('/contracts', $this->validData(['seen' => $seen]))->assertSessionHasErrors('purchase');

        $this->assertDatabaseEmpty('contracts');
    }

    public function test_form_shows_and_sends_the_offer(): void
    {
        $offers = $this->get('/contracts/create')->assertSee(':name="`seen[${label}]`"', false);

        foreach ([$this->trip->id, "{$this->trip->id}-{$this->package->id}"] as $option) {
            $offers->assertSee(Str::between(Js::from(['offer' => SeatSale::find($option)->offer()])->toHtml(), '{', "}'"), false);
        }
    }

    public function test_contract_of_a_trip_that_already_left_can_still_be_paid(): void
    {
        $contract = Contract::factory()->for($this->tripLeavingAt('2026-12-20 08:00'))->create();

        $this->post("/payments/{$contract->nextPayment->id}/receipt", ['payment_method' => 'pix'])->assertSessionHas('success');
        $this->assertSame(ContractStatus::Paid, $contract->refresh()->status);
    }

    public function test_what_was_chosen_comes_back_after_an_error(): void
    {
        $purchase = "{$this->trip->id}-{$this->package->id}";

        $this->from('/contracts/create')->followingRedirects()
            ->post('/contracts', $this->validData(['client_id' => '']))
            ->assertSee('Escolha um cliente da lista.')
            ->assertSee('<option value="'.$purchase.'" selected>', false);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function tripLeavingAt(string $departure, array $attributes = []): Trip
    {
        return Trip::factory()->create(['departure_at' => $departure, 'arrival_at' => now()->parse($departure)->addHours(6), ...$attributes]);
    }

    /**
     * O que a tela mostrava da ChocoFest antes de alguém mudar a viagem ou o pacote.
     *
     * @param  array<string, string>  $offer
     * @return array<string, string>
     */
    private function seen(array $offer): array
    {
        return ['Saída' => '28/12/2026 08:00', 'Chegada' => '28/12/2026 14:00', 'Rota' => 'Pelotas para Gramado', ...$offer];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'client_id' => $this->client->id,
            'purchase' => "{$this->trip->id}-{$this->package->id}",
            'due_dates' => ['2026-12-23'],
            ...$overrides,
        ];
    }
}
