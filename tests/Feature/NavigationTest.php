<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_home_redirects_to_trips(): void
    {
        $this->get('/')->assertRedirect('/trips');
    }

    public function test_sidebar_lists_the_modules_in_the_figma_order(): void
    {
        $this->get('/trips')->assertSeeInOrder([
            'aria-label="Menu principal"',
            'Clientes', 'Motoristas', 'Estatísticas', 'Veículos', 'Viagens', 'Contratos', 'Pacotes',
            '</nav>',
        ], false);
    }

    #[DataProvider('modules')]
    public function test_each_module_opens_and_is_highlighted_in_the_sidebar(string $path, string $title): void
    {
        $response = $this->get($path)->assertOk();

        $this->assertMatchesRegularExpression("#<h1[^>]*>{$title}</h1>#", $response->getContent());

        $this->assertSame(1, substr_count($response->getContent(), 'aria-current="page"'));
        $this->assertMatchesRegularExpression(
            '#href="[^"]*'.$path.'"\s+aria-current="page"#',
            $response->getContent(),
        );
    }

    public static function modules(): array
    {
        return [
            'clients' => ['/clients', 'Clientes'],
            'drivers' => ['/drivers', 'Motoristas'],
            'statistics' => ['/statistics', 'Estatísticas'],
            'vehicles' => ['/vehicles', 'Veículos'],
            'trips' => ['/trips', 'Viagens'],
            'contracts' => ['/contracts', 'Contratos'],
            'packages' => ['/packages', 'Pacotes'],
        ];
    }

    #[TestWith(['clients', 'state=RS', '0 clientes encontrados.'])]
    #[TestWith(['drivers', 'state=RS', '0 motoristas encontrados.'])]
    #[TestWith(['vehicles', 'type=van', '0 veículos encontrados.'])]
    #[TestWith(['trips', 'status=canceled', '0 viagens encontradas.'])]
    #[TestWith(['contracts', 'status=paid', '0 contratos encontrados.'])]
    #[TestWith(['packages', 'status=canceled', '0 pacotes encontrados.'])]
    #[TestWith(['users', 'status=blocked', '0 usuários encontrados.'])]
    #[TestWith(['activities', 'module=trips', '0 atividades encontradas.'])]
    public function test_every_list_shows_that_a_filter_is_on(string $module, string $filter, string $total): void
    {
        // Aplicar o filtro com tudo em "Todos" manda os campos vazios.
        foreach (["/{$module}", "/{$module}?search=&".strtok($filter, '=').'='] as $page) {
            $this->get($page)->assertDontSee('(filtro ligado)')->assertDontSee('Limpar busca e filtros');
        }

        $this->get("/{$module}?{$filter}")
            ->assertSeeInOrder(['(filtro ligado)', $total, 'href="'.url($module).'"', 'Limpar busca e filtros'], false);
    }

    public function test_users_page_is_reached_from_the_avatar_menu_and_not_the_sidebar(): void
    {
        $this->get('/users')
            ->assertOk()
            ->assertSee('href="'.route('users.index').'"', false)
            ->assertDontSee('aria-current="page"', false);
    }

    #[TestWith(['/users/abc/edit'])]
    #[TestWith(['/clients/abc/edit'])]
    #[TestWith(['/vehicles/abc/edit'])]
    #[TestWith(['/drivers/abc'])]
    #[TestWith(['/drivers/abc/photo'])]
    #[TestWith(['/trips/abc/edit'])]
    #[TestWith(['/packages/abc/edit'])]
    #[TestWith(['/contracts/abc/edit'])]
    #[TestWith(['/trips/99999999999999999999/edit'], 'maior que o id do banco')]
    public function test_invalid_id_in_the_address_is_not_found(string $path): void
    {
        $this->get($path)->assertNotFound();
    }

    #[TestWith(['/users'])]
    #[TestWith(['/clients'])]
    #[TestWith(['/vehicles'])]
    #[TestWith(['/drivers'])]
    #[TestWith(['/packages'])]
    #[TestWith(['/contracts'])]
    public function test_keyboard_does_not_reach_the_page_behind_an_open_drawer(string $path): void
    {
        $this->get($path)->assertDontSee(' inert ', false);

        // A página de trás termina no </main>, e a gaveta fica fora dela.
        $this->get("{$path}/create")->assertSeeInOrder([' inert ', 'aria-label="Menu principal"', '</main>', 'role="dialog"'], false);
    }
}
