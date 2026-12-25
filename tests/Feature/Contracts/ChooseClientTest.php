<?php

namespace Tests\Feature\Contracts;

use App\Enums\TripStatus;
use App\Models\Activity;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\SeatSale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * A venda começa por uma viagem, por um cliente ou do zero. O cliente é achado enquanto se digita, ou cadastrado na hora.
 */
class ChooseClientTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->actingAs(User::factory()->create());

        $this->client = Client::factory()->create(['name' => 'Ana Paula Martins', 'cpf' => '11122233396']);
        $this->trip = Trip::factory()
            ->for(Vehicle::factory()->create(['capacity' => 1]))
            ->create(['name' => 'ChocoFest', 'departure_at' => '2026-12-28 08:00', 'arrival_at' => '2026-12-28 14:00', 'ticket_price' => 40]);
    }

    #[TestWith(['ana martins'])]
    #[TestWith(['ANA'])]
    #[TestWith(['111.222'])]
    #[TestWith(['111222333-96'])]
    #[TestWith(['111 222 333 96'])]
    #[TestWith(['11122233396'])]
    public function test_client_is_found_by_name_or_cpf(string $search): void
    {
        // O e-mail e o telefone não aparecem na lista, então ninguém é achado por eles.
        Client::factory()->create(['name' => 'Bruno Costa', 'cpf' => '52998224725', 'email' => 'ana.martins@example.com', 'phone' => '11122233396']);

        $this->getJson('/clients/search?'.http_build_query(['search' => $search]))->assertOk()->assertExactJson([
            'clients' => [['id' => $this->client->id, 'name' => 'Ana Paula Martins', 'cpf' => '111.222.333-96']],
            'hasMore' => false,
        ]);
    }

    public function test_names_that_start_with_the_text_come_first(): void
    {
        foreach (['Ana Lima', 'Lima Zeca', 'Lima Érica', 'Lima Davi', 'Lima Fábio', 'Lima Bia', 'Lima Caio'] as $name) {
            Client::factory()->create(['name' => $name]);
        }

        $names = fn (bool $hasMore) => $this->getJson('/clients/search?search=lima')->assertJsonPath('hasMore', $hasMore)->json('clients.*.name');

        $this->assertSame(['Lima Bia', 'Lima Caio', 'Lima Davi', 'Lima Érica', 'Lima Fábio', 'Lima Zeca'], $names(hasMore: true));

        // Com exatamente seis, não há mais ninguém para achar.
        Client::where('name', 'Lima Caio')->delete();

        $this->assertSame(['Lima Bia', 'Lima Davi', 'Lima Érica', 'Lima Fábio', 'Lima Zeca', 'Ana Lima'], $names(hasMore: false));
    }

    public function test_cpf_that_starts_with_the_numbers_comes_first(): void
    {
        Client::factory()->create(['name' => 'Ana Lima', 'cpf' => '11529982247']);
        Client::factory()->create(['name' => 'Zeca Lima', 'cpf' => '52998224725']);

        $this->assertSame(['Zeca Lima', 'Ana Lima'], $this->getJson('/clients/search?search=529.982')->json('clients.*.name'));
    }

    public function test_accents_do_not_change_who_comes_first(): void
    {
        Client::factory()->create(['name' => 'Bia Ângela']);
        Client::factory()->create(['name' => 'Ângela Reis']);
        Client::factory()->create(['name' => 'Ana Ângela']);

        $this->assertSame(['Ângela Reis', 'Ana Ângela', 'Bia Ângela'], $this->getJson('/clients/search?search=angela')->json('clients.*.name'));
    }

    public function test_search_does_not_treat_symbols_as_wildcards(): void
    {
        $this->getJson('/clients/search?search=%25')->assertJsonPath('clients', []);
        $this->getJson('/clients/search?search=a_a')->assertJsonPath('clients', []);
    }

    #[TestWith([''])]
    #[TestWith(['?search='])]
    #[TestWith(['?search[]=ana'])]
    public function test_search_needs_a_text(string $query): void
    {
        $this->getJson("/clients/search{$query}")->assertUnprocessable();
    }

    public function test_search_is_only_for_who_is_logged_in(): void
    {
        auth()->logout();

        $this->getJson('/clients/search?search=ana')->assertUnauthorized();
    }

    public function test_form_does_not_carry_the_data_of_every_client(): void
    {
        $this->get('/contracts/create')->assertOk()->assertSee('Digite o nome ou o CPF')->assertDontSee('111.222.333-96');
    }

    public function test_sale_opens_from_the_menu_of_the_trip(): void
    {
        $page = "/trips/{$this->trip->id}/contracts/create";

        $this->get('/trips')->assertSee($page);

        $this->get($page)->assertOk()
            ->assertSee('<option value="'.$this->trip->id.'" selected>Passagem avulsa - R$ 40,00</option>', false)
            ->assertDontSee('111.222.333-96');
    }

    public function test_sale_opens_from_the_menu_of_the_client(): void
    {
        $page = "/clients/{$this->client->id}/contracts/create";

        $this->get('/clients')->assertSee($page);

        $response = $this->get($page)->assertOk()->assertDontSee('selected>Passagem avulsa', false);
        $this->assertChosen($this->client, $response);
    }

    #[TestWith([['status' => TripStatus::Canceled]])]
    #[TestWith([['departure_at' => '2026-12-23 09:59']])]
    public function test_trip_that_will_not_happen_cannot_be_sold_from_the_menu(array $attributes): void
    {
        $this->trip->update($attributes);

        $this->assertNotForSale();
    }

    public function test_full_trip_cannot_be_sold_from_the_menu(): void
    {
        $contract = Contract::factory()->for($this->trip)->create();

        $this->assertNotForSale();

        $contract->update(['status' => 'canceled']);

        $this->get('/trips')->assertSee("/trips/{$this->trip->id}/contracts/create");
    }

    public function test_client_is_registered_together_with_the_sale(): void
    {
        $this->post('/contracts', $this->newClient())
            ->assertRedirect('/contracts')
            ->assertSessionHas('success', 'Cliente e contrato cadastrados.');

        $contract = Contract::sole();

        $this->assertSame('Bruno Costa', $contract->client->name);
        $this->assertSame('52998224725', $contract->client->cpf);
        $this->assertSame('1987-08-02', $contract->client->birth_date->toDateString());
        $this->assertSame('bruno@example.com', $contract->client->email);
        $this->assertTrue($contract->trip->is($this->trip));
        $this->assertEqualsCanonicalizing(['Cadastrou o cliente Bruno Costa', 'Cadastrou o contrato de Bruno Costa na viagem ChocoFest'], Activity::latest('id')->take(2)->pluck('description')->all());
    }

    public function test_new_client_follows_the_same_rules_of_the_clients_screen(): void
    {
        $this->post('/contracts', $this->newClient(['name' => '', 'birth_date' => '2026-12-24', 'cpf' => '111.222.333-96', 'phone' => '123', 'city' => '', 'state' => 'XX']))
            ->assertSessionHasErrors(['name', 'birth_date' => 'Informe uma data de nascimento válida.', 'cpf' => 'O campo CPF já está em uso em outro cadastro.', 'phone', 'city', 'state']);

        $this->assertDatabaseCount('clients', 1);
        $this->assertDatabaseEmpty('contracts');
    }

    public function test_client_without_a_birth_date_can_still_buy(): void
    {
        $this->client->update(['birth_date' => null]);

        $this->post('/contracts', ['client_id' => $this->client->id, 'purchase' => $this->trip->id, 'due_dates' => ['2026-12-28']])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('contracts', 1);
    }

    public function test_new_client_is_not_saved_when_the_sale_is_refused(): void
    {
        Contract::factory()->for($this->trip)->for($this->client)->create();

        $this->post('/contracts', $this->newClient())->assertSessionHasErrors(['purchase' => 'A viagem ChocoFest não tem mais lugares.']);

        $this->assertDatabaseMissing('clients', ['name' => 'Bruno Costa']);
    }

    public function test_client_data_is_ignored_when_someone_was_chosen_from_the_list(): void
    {
        $this->post('/contracts', [...$this->newClient(['new_client' => null]), 'client_id' => $this->client->id])->assertSessionHasNoErrors();

        $this->assertTrue(Contract::sole()->client->is($this->client));
        $this->assertDatabaseCount('clients', 1);
    }

    public function test_chosen_client_comes_back_after_an_error(): void
    {
        $other = Client::factory()->create();

        // O cliente trocado no formulário vale mais do que o do menu.
        $response = $this->from("/clients/{$other->id}/contracts/create")->followingRedirects()->post('/contracts', ['client_id' => $this->client->id]);

        $this->assertChosen($this->client, $response);
    }

    #[TestWith([['client_search' => 'Ana']])]
    #[TestWith([['client_search' => 'Ana', 'client_id' => '']])]
    #[TestWith([['client_search' => 'Ana', 'client_id' => '99999999999999999999']])]
    #[TestWith([['client_search' => 'Ana', 'client_id' => ['1']]])]
    public function test_typed_name_comes_back_when_nobody_was_chosen(array $data): void
    {
        $this->from("/clients/{$this->client->id}/contracts/create")->followingRedirects()->post('/contracts', $data)->assertOk()
            ->assertSee($this->encoded(['client' => null, 'text' => 'Ana', 'isNew' => false]), false);
    }

    public function test_new_client_comes_back_after_an_error(): void
    {
        $this->from('/contracts/create')->followingRedirects()->post('/contracts', $this->newClient(['cpf' => '1']))
            ->assertSee($this->encoded(['isNew' => true]), false)
            ->assertSee('value="Bruno Costa"', false)
            ->assertSee('Informe um CPF válido.');
    }

    public function test_sale_comes_back_after_the_page_expires(): void
    {
        $this->app['env'] = 'production';

        $page = "/trips/{$this->trip->id}/contracts/create";
        $send = fn (array $data) => $this->withHeader('referer', url($page))->post('/contracts', ['_token' => 'vencido', ...$data])->assertRedirect($page);

        $send(['client_search' => 'Ana Paula Martins', 'client_id' => (string) $this->client->id, 'purchase' => '']);
        $this->assertChosen($this->client, $this->get($page)->assertDontSee('selected>Passagem avulsa', false));

        $send($this->newClient());
        $this->get($page)->assertSee($this->encoded(['isNew' => true]), false)->assertSee('value="Bruno Costa"', false)->assertSee('selected>Passagem avulsa', false);

        $this->assertDatabaseEmpty('contracts');
    }

    public function test_change_is_still_noticed_after_the_page_expires(): void
    {
        $this->app['env'] = 'production';

        $page = "/trips/{$this->trip->id}/contracts/create";
        $sale = ['purchase' => (string) $this->trip->id, 'seen' => SeatSale::find($this->trip->id)->offer()];
        $expire = fn () => $this->withHeader('referer', url($page))->post('/contracts', ['_token' => 'vencido', ...$sale])->assertRedirect($page);

        // A tela mostra o valor novo, mas envia o de antes, que é o que o cliente ouviu.
        $expire();
        $this->trip->update(['ticket_price' => 80]);
        $this->get($page)->assertSee('Passagem avulsa - R$ 80,00')->assertSee($this->encoded(['unchecked' => $sale]), false);

        $expire();
        $this->trip->update(['status' => TripStatus::Canceled]);
        $this->get($page)->assertSee('A viagem ChocoFest não está à venda.');
    }

    private function assertNotForSale(): void
    {
        $page = "/trips/{$this->trip->id}/contracts/create";

        $this->get('/trips')->assertSee('ChocoFest')->assertDontSee($page);
        $this->get($page)->assertOk()->assertSee('A viagem ChocoFest não está à venda.')->assertDontSee('selected>Passagem avulsa', false);
    }

    private function assertChosen(Client $client, TestResponse $response): void
    {
        $response->assertSee($this->encoded(['client' => ['id' => $client->id, 'name' => $client->name, 'cpf' => $client->formattedCpf()]]), false);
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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function newClient(array $overrides = []): array
    {
        return [
            'new_client' => '1',
            'name' => 'Bruno Costa',
            'birth_date' => '1987-08-02',
            'cpf' => '529.982.247-25',
            'phone' => '(53) 984490000',
            'email' => 'Bruno@example.com',
            'city' => 'Pelotas',
            'state' => 'RS',
            'purchase' => $this->trip->id,
            'due_dates' => ['2026-12-28'],
            ...$overrides,
        ];
    }
}
