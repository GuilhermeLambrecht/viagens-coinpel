<?php

namespace Tests\Feature\Contracts;

use App\Enums\ContractStatus;
use App\Enums\TripStatus;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Package;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Js;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ContractFormTest extends TestCase
{
    use RefreshDatabase;

    private const NOT_FOR_SALE = 'Escolha uma opção de uma viagem em andamento que ainda não saiu.';

    private Client $client;

    private Trip $trip;

    private Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->actingAs(User::factory()->create());

        $this->client = Client::factory()->create(['name' => 'Ana Paula Martins', 'cpf' => '11122233396']);
        $this->trip = $this->tripLeavingAt('2026-12-28 08:00', ['name' => 'ChocoFest', 'ticket_price' => 40]);
        $this->package = Package::factory()->for($this->trip)->create(['name' => 'ChocoFest com hotel', 'price' => 390]);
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
        $this->assertSame(ContractStatus::Paid, $contract->status);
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
        $this->post('/contracts')->assertSessionHasErrors(['client_id', 'purchase', 'status']);
    }

    #[TestWith(['client_id', '999999'])]
    #[TestWith(['purchase', 'abc'])]
    #[TestWith(['purchase', '5-'])]
    #[TestWith(['purchase', ['5']])]
    #[TestWith(['status', 'gratis'])]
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
        $other = Package::factory()->create();

        $this->post('/contracts', $this->validData(['purchase' => "{$this->trip->id}-{$other->id}"]))
            ->assertSessionHasErrors(['purchase' => self::NOT_FOR_SALE]);
    }

    public function test_form_lists_the_clients_and_what_is_for_sale_in_each_trip(): void
    {
        $this->tripLeavingAt('2026-12-24 08:00', ['name' => 'Natal Luz', 'ticket_price' => 55]);
        Package::factory()->for($this->trip)->create(['name' => 'ChocoFest básico', 'price' => 95]);

        $this->get('/contracts/create')->assertSeeInOrder([
            'Ana Paula Martins - 111.222.333-96',
            'label="Natal Luz - 24/12/2026 (', 'Passagem avulsa - R$ 55,00',
            'label="ChocoFest - 28/12/2026 (', 'Passagem avulsa - R$ 40,00', 'ChocoFest básico - R$ 95,00', 'ChocoFest com hotel - R$ 390,00',
        ], false);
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
        $this->client->delete();
        $this->trip->update(['status' => TripStatus::Canceled]);

        $this->get('/contracts/create')->assertSee('Nenhum cliente cadastrado')->assertSee('Nenhuma viagem disponível');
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

    public function test_after_the_sale_only_the_status_changes(): void
    {
        $contract = Contract::factory()->for($this->client)->for($this->trip)->create(['price' => 40]);

        $this->put("/contracts/{$contract->id}?status=pending&page=2", $this->validData(['client_id' => Client::factory()->create()->id, 'price' => 1]))
            ->assertRedirect('/contracts?status=pending&page=2')
            ->assertSessionHas('success', 'Contrato atualizado.');

        $contract->refresh();

        $this->assertSame(ContractStatus::Paid, $contract->status);
        $this->assertTrue($contract->client->is($this->client));
        $this->assertNull($contract->package);
        $this->assertSame('40.00', $contract->price);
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

    public function test_new_sale_cannot_start_canceled(): void
    {
        // "Cancelado" só aparece no filtro da lista, que fica atrás da gaveta.
        $canceledOptions = fn (string $url) => substr_count($this->get($url)->getContent(), 'Cancelado</option>');
        $this->assertSame($canceledOptions('/contracts'), $canceledOptions('/contracts/create'));

        $this->post('/contracts', $this->validData(['status' => 'canceled']))->assertSessionHasErrors('status');
        $this->assertDatabaseEmpty('contracts');
    }

    #[TestWith(['trip', 'R$ 40,00', 'R$ 80,00'])]
    #[TestWith(['package', 'R$ 390,00', 'R$ 420,00'])]
    public function test_sale_stops_when_the_price_changed_meanwhile(string $item, string $seen, string $current): void
    {
        $purchase = $item === 'trip' ? $this->trip->id : "{$this->trip->id}-{$this->package->id}";
        $data = $this->validData(['purchase' => $purchase, 'seen_price' => $seen]);

        $this->trip->update(['ticket_price' => 80]);
        $this->package->update(['price' => 420]);

        $this->post('/contracts', $data)
            ->assertSessionHasErrors(['purchase' => "O valor mudou para {$current} durante a venda. Confira com o cliente e salve de novo."]);
        $this->assertDatabaseEmpty('contracts');

        $this->post('/contracts', [...$data, 'seen_price' => $current])->assertSessionHasNoErrors();
    }

    public function test_form_sends_the_price_that_is_on_the_screen(): void
    {
        $this->get('/contracts/create')->assertSee('name="seen_price"', false)
            ->assertSee(Js::from([$this->trip->id => 'R$ 40,00', "{$this->trip->id}-{$this->package->id}" => 'R$ 390,00'])->toHtml(), false);
    }

    public function test_contract_of_a_trip_that_already_left_can_still_be_paid(): void
    {
        $contract = Contract::factory()->for($this->tripLeavingAt('2026-12-20 08:00'))->create();

        $this->put("/contracts/{$contract->id}", ['status' => 'paid'])->assertSessionHasNoErrors();
    }

    public function test_what_was_chosen_comes_back_after_an_error(): void
    {
        $purchase = "{$this->trip->id}-{$this->package->id}";

        $this->from('/contracts/create')->followingRedirects()
            ->post('/contracts', $this->validData(['client_id' => '']))
            ->assertSee('O campo cliente é obrigatório.')
            ->assertSee('<option value="'.$purchase.'" selected>', false)
            ->assertSee('<option value="paid" selected>', false);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function tripLeavingAt(string $departure, array $attributes = []): Trip
    {
        return Trip::factory()->create(['departure_at' => $departure, 'arrival_at' => now()->parse($departure)->addHours(6), ...$attributes]);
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
            'status' => 'paid',
            ...$overrides,
        ];
    }
}
