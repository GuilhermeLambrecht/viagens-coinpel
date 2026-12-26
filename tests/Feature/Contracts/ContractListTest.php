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
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ContractListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->actingAs(User::factory()->create());
    }

    public function test_list_shows_the_contract_and_the_actions(): void
    {
        $package = Package::factory()->for($this->trip('ChocoFest', '2026-12-28 08:00'))->create(['name' => 'ChocoFest com hotel']);

        $this->contract('Ana Paula Martins', $package->trip, ['package_id' => $package->id, 'price' => 1390, 'status' => ContractStatus::Paid]);

        $this->get('/contracts')->assertOk()->assertSeeInOrder([
            'Adicionar contrato', 'Pesquisar contrato',
            'Cliente', 'Viagem', 'Saída', 'Comprou', 'Valor', 'Situação',
            'Ana Paula Martins', 'ChocoFest', '28/12/2026', 'ChocoFest com hotel', 'R$ 1.390,00', 'Pago', 'Ver comprovante', 'Editar contrato', 'Deletar contrato',
        ]);
    }

    public function test_contracts_follow_the_order_of_the_trips_and_then_of_the_clients(): void
    {
        $old = $this->trip('Prova FURG', '2026-12-10 08:00');
        $onTheRoad = $this->trip('Natal Luz', '2026-12-23 08:00');
        $next = $this->trip('ChocoFest', '2026-12-28 08:00');
        $sameTime = $this->trip('Serra Gaúcha', '2026-12-28 08:00');
        $canceled = $this->trip('Fenadoce', '2026-12-24 08:00');
        $canceled->update(['status' => TripStatus::Canceled]);

        $this->contract('Antiga', $old);
        $this->contract('Bruno Silveira', $next);
        $this->contract('Carla Nunes', $sameTime);
        $this->contract('Ágata Souza', $next);
        $this->contract('Desmarcada', $canceled);
        $this->contract('Na estrada', $onTheRoad);

        $this->get('/contracts')->assertSeeInOrder(['Na estrada', 'Carla Nunes', 'Ágata Souza', 'Bruno Silveira', 'Desmarcada', 'Antiga']);
    }

    #[TestWith(['agata'])]
    #[TestWith(['missoes'])]
    #[TestWith(['com guia'])]
    #[TestWith(['agata missoes'])]
    #[TestWith(['04824710006'])]
    #[TestWith(['048.247.100-06'])]
    public function test_search_finds_by_client_cpf_trip_or_package(string $search): void
    {
        $package = Package::factory()->for($this->trip('Missões'))->create(['name' => 'Ruínas com guia']);

        $this->contract('Ágata Souza', $package->trip, ['package_id' => $package->id]);
        $this->contract('Bruno Silveira', $this->trip('ChocoFest'));
        Client::where('name', 'Ágata Souza')->update(['cpf' => '04824710006']);

        $this->get("/contracts?search={$search}")->assertSee('Ágata Souza')->assertDontSee('Bruno Silveira');
        $this->get('/contracts?search=avulsa')->assertSee('Bruno Silveira')->assertDontSee('Ágata Souza');
    }

    #[TestWith(['contracts'])]
    #[TestWith(['clients'])]
    #[TestWith(['drivers'])]
    public function test_only_a_search_with_numbers_looks_in_the_cpf(string $list): void
    {
        $looksInTheCpf = function (string $search) use ($list) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get("/{$list}?search={$search}")->assertOk();

            return collect(DB::getQueryLog())->contains(fn (array $query) => str_contains($query['query'], 'cpf'));
        };

        $this->assertFalse($looksInTheCpf('ana martins'));
        $this->assertTrue($looksInTheCpf('048'));
    }

    public function test_words_of_a_search_can_be_in_different_places(): void
    {
        $trip = $this->trip('ChocoFest');
        $this->contract('Maria Souza', $trip);
        $this->contract('Maria Reis', $this->trip('Missões'));
        $this->contract('Bruno Silveira', $trip);

        // O CPF sorteado dos outros clientes também poderia ter "048".
        foreach (['Maria Souza' => '04824710006', 'Maria Reis' => '52998224725', 'Bruno Silveira' => '11122233396'] as $name => $cpf) {
            Client::where('name', $name)->update(['cpf' => $cpf]);
        }

        foreach (['maria chocofest', 'chocofest maria', 'maria 048', '048.247 avulsa maria'] as $search) {
            $this->get("/contracts?search={$search}")->assertSee('Maria Souza')->assertDontSee('Maria Reis')->assertDontSee('Bruno Silveira');
        }

        $this->get('/contracts?search=bruno 048')->assertSee('Nenhum contrato encontrado.');
    }

    public function test_search_keeps_the_filters_on(): void
    {
        $trip = $this->trip('ChocoFest');
        $this->contract('Maria Souza', $trip, ['status' => ContractStatus::Paid]);
        $this->contract('Maria Reis', $trip);

        $this->get('/contracts?search=maria&status=paid')->assertSee('Maria Souza')->assertDontSee('Maria Reis');
    }

    public function test_list_is_filtered_by_status_and_trip_status(): void
    {
        $canceledTrip = $this->trip('Fenadoce');
        $canceledTrip->update(['status' => TripStatus::Canceled]);

        $this->contract('Ana Martins', $this->trip('ChocoFest'), ['status' => ContractStatus::Paid]);
        $this->contract('Bruno Silveira', $canceledTrip, ['status' => ContractStatus::Pending]);
        $this->contract('Rosa Teixeira', $canceledTrip, ['status' => ContractStatus::Paid]);

        $this->get('/contracts?status=paid')->assertSee('Ana Martins')->assertSee('Rosa Teixeira')->assertDontSee('Bruno Silveira');
        $this->get('/contracts?status=paid&trip_status=canceled')->assertSee('Rosa Teixeira')->assertDontSee('Ana Martins')->assertDontSee('Bruno Silveira');
        $this->get('/contracts?status=gratis')->assertRedirect('/contracts');
    }

    public function test_list_is_filtered_by_who_sold(): void
    {
        $maria = User::factory()->blocked()->create(['name' => 'Maria Reis']);
        $joao = User::factory()->create(['name' => 'João Lima']);
        $trip = $this->trip('ChocoFest');

        $this->contract('Ana Martins', $trip, ['seller_id' => $maria->id, 'status' => ContractStatus::Paid]);
        $this->contract('Bruno Silveira', $trip, ['seller_id' => $maria->id]);
        $this->contract('Rosa Teixeira', $trip, ['seller_id' => $joao->id]);
        $this->contract('Venda antiga', $trip);

        $this->get('/contracts')->assertSeeInOrder(['Vendido por:', 'Todos', 'João Lima', 'Maria Reis', 'Ana Martins', 'Bruno Silveira', 'Rosa Teixeira', 'Venda antiga']);

        $this->get("/contracts?seller={$maria->id}")
            ->assertSee('<option value="'.$maria->id.'" selected>Maria Reis</option>', false)
            ->assertSeeInOrder(['2 contratos encontrados', 'Ana Martins', 'Bruno Silveira'])
            ->assertDontSee('Rosa Teixeira')->assertDontSee('Venda antiga');

        $this->get("/contracts?seller={$maria->id}&status=paid")->assertSee('Ana Martins')->assertDontSee('Bruno Silveira');
        $this->get('/contracts?seller='.PHP_INT_MAX)->assertSee('Nenhum contrato encontrado.');
    }

    #[TestWith(['maria'])]
    #[TestWith(['0'])]
    #[TestWith(['-1'])]
    #[TestWith(['9999999999999999999'])]
    public function test_invalid_seller_shows_the_whole_list(string $seller): void
    {
        $this->get("/contracts?seller={$seller}")->assertRedirect('/contracts')->assertSessionHas('error', 'Busca ou filtro inválido. A lista mostra tudo.');
    }

    /**
     * A lista não mostra o vendedor, então a cliente Maria sumiria no meio das vendas da Maria sem ninguém entender.
     */
    public function test_search_does_not_look_in_the_name_of_the_seller(): void
    {
        $trip = $this->trip('ChocoFest');
        $maria = User::factory()->create(['name' => 'Maria Reis']);

        $this->contract('Maria Souza', $trip);
        $this->contract('Bruno Silveira', $trip, ['seller_id' => $maria->id]);

        $this->get('/contracts?search=maria')->assertSee('Maria Souza')->assertDontSee('Bruno Silveira');

        // Só o nome do filtro: a tabela não tem esta coluna.
        $this->assertSame(1, substr_count($this->get('/contracts')->getContent(), 'Vendido por'));
    }

    public function test_contract_of_a_canceled_trip_has_a_tag(): void
    {
        $trip = $this->trip('Fenadoce');
        $this->contract('Rosa Teixeira', $trip);

        // "Cancelada" também é uma opção do filtro, então o teste procura só na linha do contrato.
        $row = '#Fenadoce\s+<span[^>]*>Cancelada</span>#';

        $this->assertDoesNotMatchRegularExpression($row, $this->get('/contracts')->getContent());

        $trip->update(['status' => TripStatus::Canceled]);

        $this->assertMatchesRegularExpression($row, $this->get('/contracts')->getContent());
    }

    public function test_empty_list_shows_a_message(): void
    {
        $this->get('/contracts')->assertSee('Nenhum contrato encontrado.');
    }

    private function trip(string $name, string $departure = '2026-12-28 08:00'): Trip
    {
        return Trip::factory()->create(['name' => $name, 'departure_at' => $departure, 'arrival_at' => now()->parse($departure)->addHours(6)]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function contract(string $client, Trip $trip, array $attributes = []): Contract
    {
        return Contract::factory()->for(Client::factory()->state(['name' => $client]))->for($trip)->create($attributes);
    }
}
