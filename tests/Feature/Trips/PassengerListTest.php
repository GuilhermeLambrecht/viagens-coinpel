<?php

namespace Tests\Feature\Trips;

use App\Enums\ContractStatus;
use App\Enums\TripStatus;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Driver;
use App\Models\Package;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PassengerListTest extends TestCase
{
    use RefreshDatabase;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->actingAs(User::factory()->create());

        $this->trip = Trip::factory()
            ->for(Vehicle::factory()->create(['prefix' => 202, 'plate' => 'IVS2622', 'capacity' => 46]))
            ->for(Driver::factory()->create(['name' => 'Carlos Vinícius']))
            ->create(['name' => 'ChocoFest', 'origin' => 'Pelotas', 'destination' => 'Gramado', 'departure_at' => '2026-12-28 15:00', 'arrival_at' => '2026-12-29 02:00']);
    }

    public function test_menu_of_the_trip_opens_the_passengers_and_comes_back_to_the_same_list(): void
    {
        $page = "/trips/{$this->trip->id}/passengers?search=choco&page=1";

        $this->get('/trips?search=choco&page=1')->assertSeeInOrder(['Editar viagem', $page, 'Ver passageiros', 'Vender passagem']);

        $this->sell('Ana Martins');

        $this->get($page)->assertOk()
            ->assertSee(route('trips.index', ['search' => 'choco', 'page' => 1]))
            ->assertSee("/trips/{$this->trip->id}/boarding-list?search=choco&page=1");

        $this->get("/trips/{$this->trip->id}/boarding-list?search=choco&page=1")->assertOk()->assertSee($page);
    }

    public function test_each_passenger_appears_with_what_was_bought_and_the_payment(): void
    {
        $package = Package::factory()->for($this->trip)->create(['name' => 'ChocoFest com hotel']);

        $this->sell('Bruno Costa', ['cpf' => '52998224725', 'phone' => '5332251234', 'birth_date' => '1987-08-02']);
        $this->sell('Ana Martins', ['cpf' => '11122233396', 'phone' => '53984492078', 'birth_date' => null], ['package_id' => $package->id, 'status' => ContractStatus::Paid]);

        $this->get("/trips/{$this->trip->id}/passengers")->assertOk()->assertSeeInOrder([
            'Passageiros:', 'ChocoFest', 'Pelotas para Gramado, saída em 28/12/2026 às 15:00, veículo 202',
            'Ana Martins', '111.222.333-96', '(53) 984492078', 'Não informado', 'ChocoFest com hotel', 'Pago',
            'Bruno Costa', '529.982.247-25', '(53) 32251234', '02/08/1987', 'Passagem avulsa', 'Pendente',
        ]);

        $this->get("/trips/{$this->trip->id}/boarding-list")->assertOk()->assertSeeInOrder([
            'Lista de embarque:', 'ChocoFest',
            'Pelotas para Gramado', '202, placa IVS-2622', '28/12/2026 15:00', 'Carlos Vinícius', '29/12/2026 02:00',
            '<td class="py-2.5">1</td>', 'Ana Martins', 'Não informado', '111.222.333-96', '(53) 984492078', 'ChocoFest com hotel',
            '<td class="py-2.5">2</td>', 'Bruno Costa', '02/08/1987', '529.982.247-25', '(53) 32251234', 'Passagem avulsa',
            'Situação em 23/12/2026 às 10:00.',
        ], false);
    }

    public function test_paper_does_not_say_who_has_not_paid(): void
    {
        $this->sell('Ana Martins');

        $this->get("/trips/{$this->trip->id}/boarding-list")->assertSee('Ana Martins')->assertDontSee('Pendente')->assertDontSee('R$');
    }

    public function test_names_follow_the_portuguese_alphabet(): void
    {
        foreach (['Zeca', 'Érica', 'Fábio', 'Davi', 'ana'] as $name) {
            $this->sell($name);
        }

        foreach (['passengers', 'boarding-list'] as $page) {
            $this->get("/trips/{$this->trip->id}/{$page}")->assertSeeInOrder(['ana', 'Davi', 'Érica', 'Fábio', 'Zeca']);
        }
    }

    public function test_seats_and_money_are_added_up_without_the_canceled_contracts(): void
    {
        $this->sell('Ana Martins', contract: ['price' => 1390.5, 'status' => ContractStatus::Paid]);
        $this->sell('Bruno Costa', contract: ['price' => 40, 'status' => ContractStatus::Paid]);
        $this->sell('Carla Dias', contract: ['price' => 95.25]);
        $this->sell('Davi Reis', contract: ['price' => 700, 'status' => ContractStatus::Canceled]);

        // O contrato de outra viagem não entra na conta.
        Contract::factory()->create(['price' => 5000]);

        $page = $this->get("/trips/{$this->trip->id}/passengers")->assertDontSee('Davi Reis')->getContent();

        $this->assertSame(['Lugares vendidos' => '3', 'Lugares livres' => '43', 'Já pago' => 'R$ 1.430,50', 'Falta receber' => 'R$ 95,25'], $this->cards($page));

        $this->get("/trips/{$this->trip->id}/boarding-list")->assertDontSee('Davi Reis')->assertSeeInOrder(['Passageiros:', '<dd class="inline">3</dd>'], false);
    }

    public function test_trip_without_passengers_has_nothing_to_print(): void
    {
        $this->sell('Ana Martins', contract: ['status' => ContractStatus::Canceled]);

        $page = $this->get("/trips/{$this->trip->id}/passengers")->assertOk()
            ->assertSee('Nenhum passageiro nesta viagem.')
            ->assertDontSee('boarding-list')
            ->getContent();

        $this->assertSame(['Lugares vendidos' => '0', 'Lugares livres' => '46', 'Já pago' => 'R$ 0,00', 'Falta receber' => 'R$ 0,00'], $this->cards($page));

        $this->get("/trips/{$this->trip->id}/boarding-list")->assertOk()->assertSee('Nenhum passageiro nesta viagem.');
    }

    public function test_canceled_trip_still_shows_who_needs_to_be_warned(): void
    {
        $this->sell('Ana Martins', ['phone' => '53984492078']);
        $this->trip->update(['status' => TripStatus::Canceled]);

        $page = $this->get("/trips/{$this->trip->id}/passengers")->assertOk()
            ->assertSeeInOrder(['ChocoFest', 'Cancelada', 'Ana Martins', '(53) 984492078'])
            ->assertDontSee('boarding-list')
            ->getContent();

        // Não há mais lugar à venda nem o que cobrar.
        $this->assertSame(['Já pago' => 'R$ 0,00', 'Multas' => 'R$ 0,00', 'Já devolvido' => 'R$ 0,00', 'Falta devolver' => 'R$ 0,00'], $this->cards($page));

        $this->get("/trips/{$this->trip->id}/boarding-list")->assertSeeInOrder(['ChocoFest', 'Cancelada']);
    }

    public function test_trip_that_already_happened_keeps_its_passengers(): void
    {
        $this->sell('Ana Martins');
        $this->travelTo('2026-12-30 10:00');
        $this->trip->update(['status' => TripStatus::Completed]);

        $this->get("/trips/{$this->trip->id}/passengers")->assertSee('Ana Martins')->assertSee('boarding-list');
    }

    /**
     * A viagem sai em 28/12/2026, às 15:00, e chega no dia seguinte.
     */
    #[TestWith(['2008-12-28', false], 'faz 18 anos no dia da saída')]
    #[TestWith(['2008-12-29', true], 'faz 18 anos no dia seguinte')]
    #[TestWith(['2008-12-24', false], 'ainda tem 17 anos hoje, mas viaja com 18')]
    #[TestWith(['2026-12-23', true], 'nasceu hoje')]
    #[TestWith(['1950-01-01', false])]
    #[TestWith([null, false], 'sem a data, não dá para saber')]
    public function test_minors_are_pointed_out_by_the_age_on_the_departure_day(?string $birthDate, bool $isMinor): void
    {
        $this->sell('Ana Martins', ['birth_date' => $birthDate]);

        foreach (['passengers', 'boarding-list'] as $page) {
            $response = $this->get("/trips/{$this->trip->id}/{$page}")->assertSee('Ana Martins');

            $isMinor ? $response->assertSee('Menor de idade') : $response->assertDontSee('Menor de idade');
        }
    }

    /**
     * Quem nasceu em 29 de fevereiro só completa a idade em 1º de março quando o ano não é bissexto.
     */
    #[TestWith(['2008-02-29', '2026-02-28 23:59', true])]
    #[TestWith(['2008-02-29', '2026-03-01 00:00', false])]
    #[TestWith(['2008-10-19', '2026-10-19 00:30', false], 'nasceu no dia em que o horário de verão pulou a meia-noite')]
    #[TestWith(['2010-03-01', '2028-02-29 23:59', true])]
    #[TestWith(['2010-03-01', '2028-03-01 00:00', false])]
    public function test_leap_years_do_not_change_who_is_a_minor(string $birthDate, string $departure, bool $isMinor): void
    {
        $this->assertSame($isMinor, Client::factory()->make(['birth_date' => $birthDate])->isMinorOn(Carbon::parse($departure)));
    }

    public function test_editing_a_passenger_comes_back_to_the_passengers(): void
    {
        $contract = $this->sell('Ana Martins');
        $client = $contract->client;

        $passengers = "/trips/{$this->trip->id}/passengers?search=choco&page=1";
        $origin = http_build_query(['passengers_of' => ['trip' => $this->trip->id, 'search' => 'choco', 'page' => 1]]);
        $contractPage = "/contracts/{$contract->id}/edit?{$origin}";
        $clientPage = "/clients/{$client->id}/edit?{$origin}";

        $this->get($passengers)->assertSeeInOrder([$contractPage, 'Editar contrato', $clientPage, 'Editar cliente']);

        // Fechar a gaveta também volta.
        foreach ([$contractPage, $clientPage] as $page) {
            $this->get($page)->assertOk()->assertSee('<a href="'.e(url($passengers)).'" aria-label="Fechar" data-discard>', false);
        }

        $this->put("/clients/{$client->id}?{$origin}", [...$client->toArray(), 'city' => 'Rio Grande'])->assertRedirect($passengers)->assertSessionHas('success', 'Cliente atualizado.');
        $this->delete("/clients/{$client->id}?{$origin}")->assertRedirect($passengers)->assertSessionHas('error');
        $this->put("/contracts/{$contract->id}?{$origin}", ['status' => 'canceled'])->assertRedirect($passengers)->assertSessionHas('success', 'Contrato atualizado.');
        $this->delete("/contracts/{$contract->id}?{$origin}")->assertRedirect($passengers)->assertSessionHas('error');
    }

    #[TestWith(['passengers_of=1'])]
    #[TestWith(['passengers_of[trip]=abc'])]
    #[TestWith(['passengers_of[trip][]=1'])]
    #[TestWith(['passengers_of[search]=choco'])]
    public function test_wrong_origin_goes_back_to_the_list_of_the_module(string $origin): void
    {
        $contract = $this->sell('Ana Martins');

        $this->put("/contracts/{$contract->id}?{$origin}", ['status' => 'canceled'])->assertRedirectContains('/contracts?passengers_of');
    }

    #[TestWith(['passengers'])]
    #[TestWith(['boarding-list'])]
    public function test_only_who_is_logged_in_sees_the_passengers(string $page): void
    {
        $this->get("/trips/{$this->trip->id}/{$page}")->assertHeader('Cache-Control', 'no-store, private');
        $this->get("/trips/99999/{$page}")->assertNotFound();

        auth()->logout();

        $this->get("/trips/{$this->trip->id}/{$page}")->assertRedirect('/login');
    }

    /**
     * @param  array<string, mixed>  $client
     * @param  array<string, mixed>  $contract
     */
    private function sell(string $name, array $client = [], array $contract = []): Contract
    {
        return Contract::factory()->for($this->trip)->for(Client::factory()->create(['name' => $name, ...$client]))->create($contract);
    }

    /**
     * O nome e o valor de cada cartão.
     *
     * @return array<string, string>
     */
    private function cards(string $page): array
    {
        preg_match_all('#<dt[^>]*>(.*?)</dt>.*?<dd[^>]*>(.*?)</dd>#s', $page, $cards);

        $text = fn (string $html) => trim(preg_replace('/\s+/', ' ', strip_tags($html)));

        return array_combine(array_map($text, $cards[1]), array_map($text, $cards[2]));
    }
}
