<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EditUserTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->user = User::factory()->create(['name' => 'Maria Antônia', 'email' => 'maria@example.com']);

        $this->actingAs($this->admin);
    }

    public function test_drawer_opens_with_the_user_data_and_without_the_password(): void
    {
        $this->get("/users/{$this->user->id}/edit")
            ->assertOk()
            ->assertSee('value="Maria Antônia"', false)
            ->assertSee('value="maria@example.com"', false)
            ->assertSee('Salvar alterações')
            ->assertDontSee($this->user->password);
    }

    public function test_blank_password_keeps_the_current_one(): void
    {
        $this->put("/users/{$this->user->id}", ['name' => 'Maria da Silva', 'email' => 'silva@example.com', 'password' => ''])
            ->assertRedirect('/users')
            ->assertSessionHas('success', 'Usuário atualizado.');

        $this->user->refresh();

        $this->assertSame('Maria da Silva', $this->user->name);
        $this->assertSame('silva@example.com', $this->user->email);
        $this->assertTrue(Hash::check('password', $this->user->password));
        $this->assertFalse($this->user->must_change_password);
    }

    public function test_new_password_set_by_someone_else_is_provisional(): void
    {
        $this->put("/users/{$this->user->id}", $this->dataOf($this->user, 'provisoria'));

        $this->user->refresh();

        $this->assertTrue(Hash::check('provisoria', $this->user->password));
        $this->assertTrue($this->user->must_change_password);
    }

    public function test_new_password_ends_the_open_sessions_of_that_user(): void
    {
        $this->logInThroughTheForm($this->user);
        $this->get('/trips')->assertOk();

        // Outra pessoa troca a senha enquanto a sessão continua aberta.
        User::find($this->user->id)->update(['password' => 'provisoria', 'must_change_password' => true]);
        $this->forgetLoadedUser();

        $this->get('/first-access')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_own_password_is_changed_without_leaving_the_system(): void
    {
        $this->logInThroughTheForm($this->admin);
        $this->get('/users')->assertOk();

        $this->put("/users/{$this->admin->id}", $this->dataOf($this->admin, 'minha-senha-nova'))->assertRedirect('/users');
        $this->forgetLoadedUser();

        $this->get('/users')->assertOk();
        $this->assertFalse($this->admin->fresh()->must_change_password);
        $this->assertTrue(Hash::check('minha-senha-nova', $this->admin->fresh()->password));
    }

    public function test_user_can_keep_the_same_email_but_not_take_another_one(): void
    {
        $this->put("/users/{$this->user->id}", $this->dataOf($this->user))->assertSessionHasNoErrors();

        $this->put("/users/{$this->user->id}", ['name' => 'Maria', 'email' => $this->admin->email])
            ->assertSessionHasErrors('email');
    }

    public function test_saving_returns_to_the_same_search_and_page(): void
    {
        $this->put("/users/{$this->user->id}?search=maria&page=2", $this->dataOf($this->user))
            ->assertRedirect('/users?search=maria&page=2');
    }

    public function test_unknown_user_is_not_found(): void
    {
        $this->get('/users/999999/edit')->assertNotFound();
    }

    /**
     * O actingAs não grava o login na sessão, e estes testes dependem dela.
     */
    private function logInThroughTheForm(User $user): void
    {
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->forgetLoadedUser();
    }

    /**
     * Faz a próxima requisição carregar o usuário de novo a partir da sessão, como no navegador.
     */
    private function forgetLoadedUser(): void
    {
        $this->app['auth']->forgetGuards();
    }

    /**
     * @return array<string, string>
     */
    private function dataOf(User $user, string $password = ''): array
    {
        return ['name' => $user->name, 'email' => $user->email, 'password' => $password];
    }
}
