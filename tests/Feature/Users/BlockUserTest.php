<?php

namespace Tests\Feature\Users;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlockUserTest extends TestCase
{
    use RefreshDatabase;

    private const BLOCKED_MESSAGE = 'Este usuário está bloqueado. Fale com um administrador.';

    private User $admin;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->user = User::factory()->create(['name' => 'Maria Antônia']);
    }

    public function test_user_is_blocked_and_unblocked(): void
    {
        $this->actingAs($this->admin);

        $this->post("/users/{$this->user->id}/block")->assertRedirect('/users')->assertSessionHas('success', 'Usuário bloqueado.');
        $this->assertTrue($this->user->fresh()->isBlocked());
        $this->get('/users')->assertSee('Desbloquear usuário');

        $this->delete("/users/{$this->user->id}/block")->assertRedirect('/users')->assertSessionHas('success', 'Usuário desbloqueado.');
        $this->assertFalse($this->user->fresh()->isBlocked());
        $this->get('/users')->assertDontSee('Desbloquear usuário');
    }

    public function test_blocking_again_keeps_the_first_date(): void
    {
        $this->actingAs($this->admin);

        $this->travelTo('2026-12-20 10:00', fn () => $this->post("/users/{$this->user->id}/block"));
        $activities = Activity::count();

        $this->travelTo('2026-12-23 10:00', fn () => $this->post("/users/{$this->user->id}/block")->assertSessionHas('success'));

        $this->assertSame('2026-12-20 10:00', $this->user->refresh()->blocked_at->format('Y-m-d H:i'));
        $this->assertSame($activities, Activity::count());
    }

    public function test_blocked_user_cannot_log_in(): void
    {
        $this->user->block();

        $this->post('/login', ['email' => $this->user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => self::BLOCKED_MESSAGE]);

        $this->assertGuest();
    }

    public function test_block_is_only_revealed_with_the_right_password(): void
    {
        $this->user->block();

        $this->post('/login', ['email' => $this->user->email, 'password' => 'errada'])
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
    }

    public function test_user_blocked_while_logged_in_leaves_on_the_next_page(): void
    {
        $this->actingAs($this->user)->withSession(['visto' => 'antes do bloqueio'])->get('/trips')->assertOk();
        $token = session()->token();

        $this->user->block();

        $this->get('/trips')->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => self::BLOCKED_MESSAGE])
            ->assertSessionMissing('visto');
        $this->assertGuest();
        $this->assertNotSame($token, session()->token());
    }

    public function test_unblocked_user_can_log_in_again(): void
    {
        $this->user->block();
        $this->user->unblock();

        $this->post('/login', ['email' => $this->user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($this->user);
    }

    public function test_nobody_blocks_their_own_account(): void
    {
        $this->user->delete();

        $this->actingAs($this->admin);

        $this->get('/users')->assertSee('Editar usuário')->assertDontSee('Bloquear usuário');
        $this->post("/users/{$this->admin->id}/block")->assertForbidden();
        $this->assertFalse($this->admin->fresh()->isBlocked());
    }

    public function test_list_is_filtered_by_status(): void
    {
        User::factory()->blocked()->create(['name' => 'Ricardo Martins']);

        $this->actingAs($this->admin);

        $this->get('/users')->assertSee('Maria Antônia')->assertSee('Ricardo Martins');
        $this->get('/users?status=active')->assertSee('Maria Antônia')->assertDontSee('Ricardo Martins');
        $this->get('/users?status=blocked')->assertDontSee('Maria Antônia')->assertSee('Ricardo Martins');
        $this->get('/users?status=outro')->assertRedirect('/users');
    }

    public function test_filter_and_search_work_together(): void
    {
        User::factory()->blocked()->create(['name' => 'Maria Bloqueada']);

        $this->actingAs($this->admin)->get('/users?search=maria&status=blocked')
            ->assertSee('Maria Bloqueada')
            ->assertDontSee('Maria Antônia');
    }
}
