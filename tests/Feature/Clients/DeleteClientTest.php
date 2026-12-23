<?php

namespace Tests\Feature\Clients;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteClientTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = Client::factory()->create();

        $this->actingAs(User::factory()->create());
    }

    public function test_client_is_deleted(): void
    {
        $this->delete("/clients/{$this->client->id}?state=RS")
            ->assertRedirect('/clients?state=RS')
            ->assertSessionHas('success', 'Cliente deletado.');

        $this->assertModelMissing($this->client);
    }

    public function test_trash_button_only_appears_when_editing(): void
    {
        $this->get('/clients/create')->assertDontSee('aria-label="Deletar cliente"', false);
        $this->get("/clients/{$this->client->id}/edit")->assertSee('aria-label="Deletar cliente"', false);
    }

    public function test_visitors_cannot_see_or_delete(): void
    {
        $this->post('/logout');

        $this->get('/clients')->assertRedirect('/login');
        $this->delete("/clients/{$this->client->id}")->assertRedirect('/login');
        $this->assertModelExists($this->client);
    }
}
