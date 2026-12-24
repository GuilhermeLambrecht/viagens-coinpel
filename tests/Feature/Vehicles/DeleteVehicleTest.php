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

    public function test_confirmation_shows_the_prefix_and_the_plate_of_the_list(): void
    {
        $this->vehicle->update(['name' => 'Expresso', 'prefix' => 202, 'plate' => 'IVS2622']);

        // Na edição, a lixeira da gaveta se soma à da lista, que continua atrás.
        foreach (['/vehicles' => 1, "/vehicles/{$this->vehicle->id}/edit" => 2] as $page => $times) {
            $this->assertSame($times, substr_count($this->get($page)->getContent(), 'Expresso (prefixo 202, placa IVS-2622)'));
        }
    }

    public function test_visitors_cannot_delete(): void
    {
        $this->post('/logout');

        $this->delete("/vehicles/{$this->vehicle->id}")->assertRedirect('/login');
        $this->assertModelExists($this->vehicle);
    }
}
