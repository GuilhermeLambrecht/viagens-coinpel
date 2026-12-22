<?php

namespace Tests\Feature\Drivers;

use App\Enums\State;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DriverListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_cards_show_name_email_and_actions(): void
    {
        Driver::factory()->create(['name' => 'Carlos Roberto', 'email' => 'carlos.r@example.com']);

        $this->get('/drivers')->assertOk()->assertSeeInOrder([
            'Adicionar motorista', 'Pesquisar motorista', 'Carlos Roberto', 'carlos.r@example.com', 'Editar motorista', 'Deletar motorista',
        ]);
    }

    public function test_drivers_are_in_alphabetical_order(): void
    {
        foreach (['Jones', 'álvaro', 'João', 'Bruna'] as $name) {
            Driver::factory()->create(['name' => $name]);
        }

        $this->get('/drivers')->assertSeeInOrder(['álvaro', 'Bruna', 'João', 'Jones']);
    }

    #[TestWith(['joao'])]
    #[TestWith(['joao.s@example'])]
    #[TestWith(['123456'])]
    #[TestWith(['04824710006'])]
    #[TestWith(['048.247.100-06'])]
    public function test_search_finds_by_name_email_registration_or_cpf(string $search): void
    {
        Driver::factory()->create(['name' => 'João Silva', 'email' => 'joao.s@example.com', 'registration_number' => '123456', 'cpf' => '04824710006']);
        Driver::factory()->create(['name' => 'Maria Souza', 'email' => 'maria@example.com', 'registration_number' => '987', 'cpf' => '52998224725']);

        $this->get('/drivers?'.http_build_query(['search' => $search]))
            ->assertSee('João Silva')
            ->assertDontSee('Maria Souza');
    }

    public function test_list_is_filtered_by_city_and_state(): void
    {
        Driver::factory()->create(['name' => 'Ana', 'city' => 'Pelotas', 'state' => State::RS]);
        Driver::factory()->create(['name' => 'Bento', 'city' => 'Rio Grande', 'state' => State::RS]);
        Driver::factory()->create(['name' => 'Caio', 'city' => 'Florianópolis', 'state' => State::SC]);

        $this->get('/drivers')->assertSeeInOrder(['Cidade', 'Florianópolis', 'Pelotas', 'Rio Grande', 'Estado']);
        $this->get('/drivers?state=RS')->assertSee('>Ana</', false)->assertSee('>Bento</', false)->assertDontSee('>Caio</', false);
        $this->get('/drivers?state=RS&city=Pelotas')->assertSee('>Ana</', false)->assertDontSee('>Bento</', false);
        $this->get('/drivers?state=XX')->assertRedirect('/drivers');
    }

    public function test_empty_list_shows_a_message(): void
    {
        $this->get('/drivers')->assertSee('Nenhum motorista encontrado.');
    }
}
