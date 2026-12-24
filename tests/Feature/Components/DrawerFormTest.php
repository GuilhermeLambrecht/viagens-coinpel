<?php

namespace Tests\Feature\Components;

use App\Models\Client;
use App\Models\Contract;
use App\Models\Driver;
use App\Models\Package;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * A gaveta que cadastra e edita: para onde o formulário vai e para onde se volta.
 */
class DrawerFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    #[TestWith(['clients'])]
    #[TestWith(['contracts'])]
    #[TestWith(['packages'])]
    #[TestWith(['users'])]
    #[TestWith(['vehicles'])]
    public function test_new_record_is_created(string $module): void
    {
        $this->get("/{$module}/create")->assertOk()
            ->assertSee('<form method="POST" action="'.url($module).'"', false)
            ->assertDontSee('name="_method" value="PUT"', false)
            ->assertSee('Finalizar cadastro');
    }

    #[TestWith(['clients', Client::class])]
    #[TestWith(['contracts', Contract::class])]
    #[TestWith(['packages', Package::class])]
    #[TestWith(['users', User::class])]
    #[TestWith(['vehicles', Vehicle::class])]
    public function test_existing_record_is_updated_and_the_search_is_kept(string $module, string $model): void
    {
        $record = $model::factory()->create();

        $this->get("/{$module}/{$record->id}/edit?search=maria&page=1")->assertOk()
            ->assertSee('<form method="POST" action="'.url("/{$module}/{$record->id}").'?search=maria&amp;page=1"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('<a href="'.url($module).'?search=maria&amp;page=1" aria-label="Fechar">', false)
            ->assertSee('Salvar alterações');
    }

    public function test_drawer_knows_when_there_is_something_to_discard(): void
    {
        $opensWithChanges = fn (string $path) => (bool) preg_match('/x-data="drawer\([^"]*, true\)"/', $this->get($path)->assertSee('x-data="drawer(', false)->getContent());

        $this->assertFalse($opensWithChanges('/clients/create'));

        // Depois de um erro, os campos têm o que foi digitado e ainda não foi salvo.
        $this->from('/clients/create')->post('/clients', ['name' => 'Ana Paula']);
        $this->assertTrue($opensWithChanges('/clients/create'));

        // A foto recusada não deixa nada digitado.
        $page = '/drivers/'.Driver::factory()->create()->id;

        $this->from($page)->put("{$page}/photo", ['_method' => 'PUT', '_token' => 'x'])->assertSessionHasErrors('photo');
        $this->assertFalse($opensWithChanges($page));
    }
}
