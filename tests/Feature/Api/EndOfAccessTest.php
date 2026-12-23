<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndOfAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());

        $this->user = User::factory()->create(['name' => 'Maria Antônia', 'email' => 'maria@example.com']);
        $this->user->createToken('api');
    }

    public function test_new_password_ends_the_access(): void
    {
        $this->updateUser(['password' => 'provisoria-nova']);

        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_editing_the_name_keeps_the_access(): void
    {
        $this->updateUser(['name' => 'Maria Antônia Souza']);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_blocking_ends_the_access_even_after_unblocking(): void
    {
        $this->post("/users/{$this->user->id}/block")->assertRedirect('/users');
        $this->delete("/users/{$this->user->id}/block")->assertRedirect('/users');

        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_deleting_the_user_ends_the_access(): void
    {
        $this->delete("/users/{$this->user->id}")->assertRedirect('/users');

        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_access_of_other_users_continues(): void
    {
        User::factory()->create()->createToken('api');

        $this->user->block();

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    /**
     * @param  array<string, string>  $data
     */
    private function updateUser(array $data): void
    {
        $this->put("/users/{$this->user->id}", [...$this->user->only('name', 'email'), ...$data])
            ->assertRedirect('/users')
            ->assertSessionHasNoErrors();
    }
}
