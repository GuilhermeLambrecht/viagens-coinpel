<?php

namespace Tests\Feature\Drivers;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteDriverTest extends TestCase
{
    use RefreshDatabase;

    private Driver $driver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->driver = Driver::factory()->create();

        $this->actingAs(User::factory()->create());
    }

    public function test_driver_is_deleted(): void
    {
        $this->delete("/drivers/{$this->driver->id}?city=Pelotas")
            ->assertRedirect('/drivers?city=Pelotas')
            ->assertSessionHas('success', 'Motorista deletado.');

        $this->assertModelMissing($this->driver);
    }

    public function test_trash_button_appears_in_the_details_and_when_editing(): void
    {
        $this->get('/drivers/create')->assertDontSee('aria-label="Deletar motorista"', false);
        $this->get("/drivers/{$this->driver->id}")->assertSee('aria-label="Deletar motorista"', false);
        $this->get("/drivers/{$this->driver->id}/edit")->assertSee('aria-label="Deletar motorista"', false);
    }

    public function test_visitors_cannot_delete(): void
    {
        $this->post('/logout');

        $this->delete("/drivers/{$this->driver->id}")->assertRedirect('/login');
        $this->assertModelExists($this->driver);
    }
}
