<?php

namespace Tests\Feature\Packages;

use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeletePackageTest extends TestCase
{
    use RefreshDatabase;

    private Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->package = Package::factory()->create();

        $this->actingAs(User::factory()->create());
    }

    public function test_package_is_deleted_and_the_trip_stays(): void
    {
        $this->delete("/packages/{$this->package->id}?item=lodging")
            ->assertRedirect('/packages?item=lodging')
            ->assertSessionHas('success', 'Pacote deletado.');

        $this->assertModelMissing($this->package);
        $this->assertModelExists($this->package->trip);
    }

    public function test_trash_button_only_appears_when_editing(): void
    {
        $this->get('/packages/create')->assertDontSee('aria-label="Deletar pacote"', false);
        $this->get("/packages/{$this->package->id}/edit")->assertSee('aria-label="Deletar pacote"', false);
    }

    public function test_visitors_cannot_see_or_delete(): void
    {
        $this->post('/logout');

        $this->get('/packages')->assertRedirect('/login');
        $this->delete("/packages/{$this->package->id}")->assertRedirect('/login');
        $this->assertModelExists($this->package);
    }
}
