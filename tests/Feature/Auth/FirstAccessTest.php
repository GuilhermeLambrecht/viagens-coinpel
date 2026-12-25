<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class FirstAccessTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['/'])]
    #[TestWith(['/trips'])]
    #[TestWith(['/users'])]
    public function test_user_with_provisional_password_cannot_use_the_system(string $path): void
    {
        $this->actingAs($this->newUser())->get($path)->assertRedirect('/first-access');
    }

    public function test_new_password_page_is_displayed(): void
    {
        $this->actingAs($this->newUser())->get('/first-access')
            ->assertOk()
            ->assertSeeInOrder(['Crie uma nova senha:', 'Nova senha:', 'Repetir senha:', 'Confirmar']);
    }

    public function test_user_creates_a_new_password_and_gets_access(): void
    {
        $user = $this->newUser();

        $this->actingAs($user)->get('/first-access');
        $session = session()->getId();
        $this->withCookie(config('session.cookie'), $session);

        $this->put('/first-access', $this->passwords('nova-senha-1'))->assertRedirect('/trips');
        $this->assertNotSame($session, session()->getId());
        $this->withCookie(config('session.cookie'), session()->getId());

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('nova-senha-1', $user->password));
        $this->get('/trips')->assertOk();
    }

    public function test_user_returns_to_the_requested_page_after_creating_the_password(): void
    {
        $this->actingAs($this->newUser())->get('/vehicles');

        $this->put('/first-access', $this->passwords('nova-senha-1'))->assertRedirect('/vehicles');
    }

    public function test_password_is_never_stored_as_plain_text(): void
    {
        $user = $this->newUser();

        $this->actingAs($user)->put('/first-access', $this->passwords('nova-senha-1'));

        $this->assertDatabaseMissing('users', ['password' => 'nova-senha-1']);
        $this->assertTrue(Hash::isHashed($user->refresh()->password));
    }

    #[TestWith(['provisoria1', 'provisoria1', 'A nova senha deve ser diferente da senha provisória.'])]
    #[TestWith(['curta', 'curta', 'O campo senha deve ter pelo menos 8 caracteres.'])]
    #[TestWith(['so-letras', 'so-letras', 'O campo senha deve ter pelo menos uma letra e um número.'])]
    #[TestWith(['12345678', '12345678', 'O campo senha deve ter pelo menos uma letra e um número.'])]
    #[TestWith(['nova-senha-1', 'nova-senha-2', 'A confirmação do campo senha não confere.'])]
    #[TestWith(['', '', 'O campo senha é obrigatório.'])]
    public function test_invalid_passwords_are_rejected(string $password, string $confirmation, string $message): void
    {
        $user = $this->newUser();

        $this->actingAs($user)
            ->put('/first-access', ['password' => $password, 'password_confirmation' => $confirmation])
            ->assertSessionHasErrors(['password' => $message]);

        $this->assertTrue($user->refresh()->must_change_password);
    }

    public function test_page_is_only_for_users_with_a_provisional_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/first-access')->assertRedirect('/trips');
        $this->actingAs($user)->put('/first-access', $this->passwords('nova-senha-1'))->assertForbidden();

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    private function newUser(): User
    {
        return User::factory()->withProvisionalPassword()->create(['password' => 'provisoria1']);
    }

    /**
     * @return array<string, string>
     */
    private function passwords(string $password): array
    {
        return ['password' => $password, 'password_confirmation' => $password];
    }
}
