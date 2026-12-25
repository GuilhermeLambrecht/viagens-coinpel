<?php

namespace Tests\Feature\Activities;

use App\Enums\ActivityAction;
use App\Enums\ActivityModule;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ActivityListTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => 'Pedro Costa']);
        $this->actingAs($this->user);

        Activity::query()->delete();
    }

    public function test_list_shows_the_newest_first(): void
    {
        $this->activity(['user_name' => 'Maria Reis', 'description' => 'Editou o motorista Carlos', 'details' => 'Dados alterados: Telefone', 'ip_address' => '10.0.0.7'], '2026-12-22 08:15');
        $this->activity(['user_name' => 'Pedro Costa', 'description' => 'Deletou o cliente Ana', 'details' => null], '2026-12-23 09:30');

        $this->get('/activities')->assertOk()->assertSeeInOrder([
            'Pesquisar atividade',
            'Quando', 'Quem', 'O que fez', 'Detalhes', 'IP',
            '23/12/2026 09:30', 'Pedro Costa', 'Deletou o cliente Ana',
            '22/12/2026 08:15', 'Maria Reis', 'Editou o motorista Carlos', 'Dados alterados: Telefone', '10.0.0.7',
        ])->assertDontSee('Limpar busca e filtros');
    }

    public function test_page_is_reached_from_the_avatar_menu(): void
    {
        $this->get('/trips')->assertSeeInOrder(['Usuários', 'href="'.route('activities.index').'"', 'Atividades', 'Sair'], false);
    }

    #[TestWith(['maria'], 'quem')]
    #[TestWith(['vinicius'], 'nome, sem acento')]
    #[TestWith(['TELEFONE'], 'detalhes')]
    #[TestWith(['10.0.0.7'], 'IP')]
    #[TestWith(['22/12/2026'], 'dia')]
    #[TestWith(['08:15'], 'horário')]
    #[TestWith(['editou maria  telefone'], 'palavras de colunas diferentes')]
    public function test_search_finds_anything_shown_on_the_screen(string $search): void
    {
        $this->activity(['user_name' => 'Maria Reis', 'description' => 'Editou o motorista Carlos Vinícius', 'details' => 'Dados alterados: Telefone', 'ip_address' => '10.0.0.7'], '2026-12-22 08:15');
        $this->activity(['user_name' => 'João Alves', 'description' => 'Editou o cliente Ana', 'details' => 'Dados alterados: CEP'], '2026-12-23 09:30');

        $this->get('/activities?'.http_build_query(['search' => $search]))
            ->assertSee('Carlos Vinícius')->assertDontSee('cliente Ana')
            ->assertSee('1 atividade encontrada.')->assertSee('Limpar busca e filtros');
    }

    public function test_search_needs_every_word(): void
    {
        $this->activity(['user_name' => 'Maria Reis', 'description' => 'Editou o cliente Ana']);

        $this->get('/activities?search=maria+gramado')->assertSee('Nenhuma atividade encontrada.')->assertSee('0 atividades encontradas.');
        $this->get('/activities?search=100%25')->assertSee('Nenhuma atividade encontrada.');
    }

    public function test_list_is_filtered_by_person_action_and_module(): void
    {
        $this->activity(['user_id' => 7001, 'user_name' => 'Maria Reis', 'description' => 'Deletou o pacote Azul', 'action' => ActivityAction::Deleted, 'module' => ActivityModule::Packages]);
        $this->activity(['user_id' => 7001, 'user_name' => 'Maria Reis', 'description' => 'Editou o pacote Verde', 'module' => ActivityModule::Packages]);
        $this->activity(['user_id' => 7002, 'user_name' => 'João Alves', 'description' => 'Deletou o cliente Ana', 'action' => ActivityAction::Deleted, 'module' => ActivityModule::Clients]);

        $this->get('/activities?user=7001')->assertSee('pacote Azul')->assertSee('pacote Verde')->assertDontSee('cliente Ana');
        $this->get('/activities?action=deleted')->assertSee('pacote Azul')->assertSee('cliente Ana')->assertDontSee('pacote Verde');
        $this->get('/activities?module=packages')->assertSee('pacote Azul')->assertSee('pacote Verde')->assertDontSee('cliente Ana');
        $this->get('/activities?user=7001&action=deleted&module=packages&search=azul')->assertSee('pacote Azul')->assertDontSee('pacote Verde')->assertDontSee('cliente Ana');
    }

    public function test_period_includes_the_first_and_the_last_day(): void
    {
        $this->activity(['description' => 'Véspera'], '2026-12-20 23:59:59');
        $this->activity(['description' => 'Primeiro minuto'], '2026-12-21 00:00:00');
        $this->activity(['description' => 'Último minuto'], '2026-12-22 23:59:59');
        $this->activity(['description' => 'Dia seguinte'], '2026-12-23 00:00:00');

        $this->get('/activities?from=2026-12-21&until=2026-12-22')->assertSee('Primeiro minuto')->assertSee('Último minuto')->assertDontSee('Véspera')->assertDontSee('Dia seguinte');
        $this->get('/activities?from=2026-12-22')->assertSee('Último minuto')->assertSee('Dia seguinte')->assertDontSee('Primeiro minuto');
        $this->get('/activities?until=2026-12-20')->assertSee('Véspera')->assertDontSee('Primeiro minuto')->assertSee('value="2026-12-20"', false);
    }

    public function test_person_filter_has_one_option_each_with_the_latest_name(): void
    {
        $this->activity(['user_id' => 7001, 'user_name' => 'Maria Reis']);
        $this->activity(['user_id' => 7001, 'user_name' => 'Maria Reis Souza']);
        $this->activity(['user_id' => 7002, 'user_name' => 'Ágata Lima']);
        $this->activity(['user_id' => null, 'user_name' => 'Sistema']);

        $this->get('/activities')->assertViewHas('users', fn (array $users) => $users === [7002 => 'Ágata Lima', 7001 => 'Maria Reis Souza']);
    }

    #[TestWith(['user=abc'])]
    #[TestWith(['user=0'])]
    #[TestWith(['user=99999999999999999999'])]
    #[TestWith(['action=outra'])]
    #[TestWith(['module=outro'])]
    #[TestWith(['from=ontem'])]
    #[TestWith(['until=0000-01-01'])]
    #[TestWith(['from=0026-12-21'])]
    public function test_invalid_filter_goes_back_to_the_full_list(string $query): void
    {
        $this->get("/activities?{$query}")->assertRedirect('/activities');
        $this->get('/activities')->assertSee('Busca ou filtro inválido. A lista mostra tudo.');
    }

    public function test_pages_keep_the_search_and_the_filters(): void
    {
        foreach (range(1, 21) as $number) {
            $this->activity(['description' => "Editou o veículo {$number}"]);
        }

        $this->get('/activities?search=veiculo&action=updated')
            ->assertSee('Página 1 de 2')
            ->assertSee(e(route('activities.index').'?search=veiculo&action=updated&page=2'), false);
    }

    public function test_the_log_can_only_be_read(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_contains($route->uri(), 'activit'));

        $this->assertSame([['GET', 'HEAD']], $routes->map->methods()->values()->all());
        $this->delete('/activities')->assertMethodNotAllowed();
    }

    public function test_texts_typed_by_people_are_shown_as_text(): void
    {
        $this->activity(['details' => '<script>alert(1)</script>']);

        $this->get('/activities')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;alert(1)', false);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function activity(array $data, string $when = '2026-12-23 10:00'): Activity
    {
        return Activity::factory()->create([...$data, 'created_at' => $when]);
    }
}
