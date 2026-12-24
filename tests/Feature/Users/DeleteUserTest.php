<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteUserTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->user = User::factory()->create(['email' => 'maria@example.com']);

        $this->actingAs($this->admin);
    }

    public function test_user_is_deleted(): void
    {
        $this->delete("/users/{$this->user->id}?search=maria")
            ->assertRedirect('/users?search=maria')
            ->assertSessionHas('success', 'Usuário deletado.');

        $this->assertModelMissing($this->user);
    }

    public function test_email_of_a_deleted_user_can_be_registered_again(): void
    {
        $this->delete("/users/{$this->user->id}");

        $this->post('/users', ['name' => 'Maria', 'email' => 'maria@example.com', 'password' => 'provisoria1'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'maria@example.com']);
    }

    public function test_deleted_user_leaves_the_system(): void
    {
        $this->post('/logout');
        $this->post('/login', ['email' => 'maria@example.com', 'password' => 'password']);
        $this->get('/trips')->assertOk();

        User::destroy($this->user->id);
        $this->app['auth']->forgetGuards();

        $this->get('/trips')->assertRedirect('/login');
    }

    public function test_nobody_deletes_their_own_account(): void
    {
        $this->delete("/users/{$this->admin->id}")->assertForbidden();
        $this->assertModelExists($this->admin);

        $this->get("/users/{$this->admin->id}/edit")->assertDontSee('aria-label="Deletar usuário"', false);
        $this->get("/users/{$this->user->id}/edit")->assertSee('aria-label="Deletar usuário"', false);
    }

    public function test_opening_the_delete_address_by_link_deletes_nothing(): void
    {
        $this->get("/users/{$this->user->id}")->assertMethodNotAllowed();
        $this->assertModelExists($this->user);
    }
}
