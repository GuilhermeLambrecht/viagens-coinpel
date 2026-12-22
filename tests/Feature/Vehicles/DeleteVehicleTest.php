<?php

namespace Tests\Feature\Vehicles;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteVehicleTest extends TestCase
{
    use RefreshDatabase;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->vehicle = Vehicle::factory()->create();

        $this->actingAs(User::factory()->create());
    }

    public function test_vehicle_is_deleted(): void
    {
        $this->delete("/vehicles/{$this->vehicle->id}?type=coach")
            ->assertRedirect('/vehicles?type=coach')
            ->assertSessionHas('success', 'Veículo deletado.');

        $this->assertModelMissing($this->vehicle);
    }

    public function test_trash_button_only_appears_when_editing(): void
    {
        $this->get('/vehicles/create')->assertDontSee('aria-label="Deletar veículo"', false);
        $this->get("/vehicles/{$this->vehicle->id}/edit")->assertSee('aria-label="Deletar veículo"', false);
    }

    public function test_visitors_cannot_delete(): void
    {
        $this->post('/logout');

        $this->delete("/vehicles/{$this->vehicle->id}")->assertRedirect('/login');
        $this->assertModelExists($this->vehicle);
    }
}
