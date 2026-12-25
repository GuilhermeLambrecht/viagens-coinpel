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
    #[TestWith(['drivers'])]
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
    #[TestWith(['drivers', Driver::class])]
    #[TestWith(['packages', Package::class])]
    #[TestWith(['users', User::class])]
    #[TestWith(['vehicles', Vehicle::class])]
    public function test_existing_record_is_updated_and_the_search_is_kept(string $module, string $model): void
    {
        $record = $model::factory()->create();

        $this->get("/{$module}/{$record->id}/edit?search=maria&page=1")->assertOk()
            ->assertSee('<form method="POST" action="'.url("/{$module}/{$record->id}").'?search=maria&amp;page=1"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('<a href="'.url($module).'?search=maria&amp;page=1" aria-label="Fechar" data-discard>', false)
            ->assertSee('Salvar alterações');
    }

    public function test_form_knows_when_there_is_something_to_discard(): void
    {
        $opensWithChanges = fn (string $path) => str_contains($this->get($path)->assertSee('x-data="unsavedChanges(', false)->getContent(), 'x-data="unsavedChanges(true)"');

        $this->assertFalse($opensWithChanges('/clients/create'));

        // Depois de um erro, os campos têm o que foi digitado e ainda não foi salvo.
        $this->from('/clients/create')->post('/clients', ['name' => 'Ana Paula']);
        $this->assertTrue($opensWithChanges('/clients/create'));

        $this->from('/trips/create')->post('/trips', ['name' => 'ChocoFest']);
        $this->assertTrue($opensWithChanges('/trips/create'));
        $this->assertFalse($opensWithChanges('/trips/create'));
    }

    public function test_driver_drawer_sends_the_photo_and_scrolls_with_its_buttons(): void
    {
        $this->get('/drivers/create')->assertOk()
            ->assertSee('<form method="POST" action="'.url('drivers').'" class="min-h-0 flex-1 overflow-y-auto" enctype="multipart/form-data">', false);
    }
}
