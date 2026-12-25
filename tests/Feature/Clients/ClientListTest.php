<?php

namespace Tests\Feature\Clients;

use App\Enums\State;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ClientListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_list_shows_the_client_and_the_actions(): void
    {
        Client::factory()->create(['name' => 'João Silva', 'cpf' => '04824710006', 'phone' => '53984492078', 'city' => 'Pelotas', 'state' => State::RS]);

        $this->get('/clients')->assertOk()->assertSeeInOrder([
            'Adicionar cliente', 'Pesquisar cliente',
            'Nome', 'CPF', 'Telefone', 'Cidade',
            'João Silva', '048.247.100-06', '(53) 984492078', 'Pelotas/RS', 'Editar cliente', 'Deletar cliente',
        ]);
    }

    public function test_clients_are_in_alphabetical_order(): void
    {
        foreach (['Jones', 'álvaro', 'João', 'Bruna'] as $name) {
            Client::factory()->create(['name' => $name]);
        }

        $this->get('/clients')->assertSeeInOrder(['álvaro', 'Bruna', 'João', 'Jones']);
    }

    #[TestWith(['joao'])]
    #[TestWith(['joão pereira'])]
    #[TestWith(['silva  joao'])]
    #[TestWith(['53 984492078'])]
    #[TestWith(['joao 048.247'])]
    #[TestWith(['joao.s@example'])]
    #[TestWith(['04824710006'])]
    #[TestWith(['048.247.100-06'])]
    #[TestWith(['984492078'])]
    #[TestWith(['(53) 984492078'])]
    #[TestWith(['98449-2078'])]
    #[TestWith(['( 53 ) 98449 - 2078'])]
    #[TestWith(['048.247.100 - 06'])]
    public function test_search_finds_by_name_email_cpf_or_phone(string $search): void
    {
        Client::factory()->create(['name' => 'João Silva Pereira', 'email' => 'joao.s@example.com', 'cpf' => '04824710006', 'phone' => '53984492078']);
        Client::factory()->create(['name' => 'Maria Silva', 'email' => null, 'cpf' => '52998224725', 'phone' => '5332251234']);

        $this->get('/clients?'.http_build_query(['search' => $search]))
            ->assertSee('João Silva')
            ->assertDontSee('Maria Silva');
    }

    public function test_list_is_filtered_by_city_and_state(): void
    {
        Client::factory()->create(['name' => 'Ana', 'city' => 'Pelotas', 'state' => State::RS]);
        Client::factory()->create(['name' => 'Bento', 'city' => 'Rio Grande', 'state' => State::RS]);
        Client::factory()->create(['name' => 'Caio', 'city' => 'Florianópolis', 'state' => State::SC]);

        $this->get('/clients')->assertSeeInOrder(['Cidade', 'Florianópolis', 'Pelotas', 'Rio Grande', 'Estado']);
        $this->get('/clients?state=RS')->assertSee('>Ana</', false)->assertSee('>Bento</', false)->assertDontSee('>Caio</', false);
        $this->get('/clients?state=RS&city=Pelotas')->assertSee('>Ana</', false)->assertDontSee('>Bento</', false);
        $this->get('/clients?state=XX')->assertRedirect('/clients');
    }

    public function test_empty_list_shows_a_message(): void
    {
        $this->get('/clients')->assertSee('Nenhum cliente encontrado.');
    }
}
