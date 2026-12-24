<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CreateUserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_drawer_has_the_figma_fields(): void
    {
        $this->get('/users/create')->assertOk()->assertSeeInOrder([
            'role="dialog"', 'Nome completo:', 'E-mail:', 'Senha provisória:', 'Finalizar cadastro', 'Cancelar',
        ], false);
    }

    public function test_drawer_closes_back_to_the_same_search(): void
    {
        $this->get('/users/create?search=maria')->assertSee('href="'.route('users.index', ['search' => 'maria']).'"', false);
    }

    public function test_user_is_created_with_a_provisional_and_encrypted_password(): void
    {
        $this->post('/users', $this->validData(['email' => 'Maria@Example.com']))
            ->assertRedirect('/users')
            ->assertSessionHas('success', 'Usuário cadastrado.');

        $user = User::firstWhere('email', 'maria@example.com');

        $this->assertSame('Maria Antônia da Silva', $user->name);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(Hash::check('provisoria1', $user->password));
        $this->assertNotSame('provisoria1', $user->getRawOriginal('password'));
    }

    public function test_created_user_has_to_change_the_password_on_first_access(): void
    {
        $this->post('/users', $this->validData());
        $this->post('/logout');

        $this->post('/login', ['email' => 'maria@example.com', 'password' => 'provisoria1']);

        $this->get('/trips')->assertRedirect('/first-access');
    }

    public function test_all_fields_are_required(): void
    {
        $this->post('/users')->assertSessionHasErrors([
            'name' => 'O campo nome é obrigatório.',
            'email' => 'O campo e-mail é obrigatório.',
            'password' => 'O campo senha provisória é obrigatório.',
        ]);
    }

    public function test_provisional_password_needs_eight_characters(): void
    {
        $this->post('/users', $this->validData(['password' => 'senha-1']))->assertSessionHasErrors(['password' => 'O campo senha provisória deve ter pelo menos 8 caracteres.']);
    }

    #[TestWith(['so-letras'])]
    #[TestWith(['12345678'])]
    #[TestWith(['--------'])]
    public function test_provisional_password_needs_a_letter_and_a_number(string $password): void
    {
        $this->post('/users', $this->validData(['password' => $password]))
            ->assertSessionHasErrors(['password' => 'O campo senha provisória deve ter pelo menos uma letra e um número.']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_email_must_be_valid(): void
    {
        $this->post('/users', $this->validData(['email' => 'maria']))->assertSessionHasErrors('email');
    }

    public function test_email_cannot_be_repeated_even_with_different_case(): void
    {
        User::factory()->create(['email' => 'maria@example.com']);

        $this->post('/users', $this->validData(['email' => 'MARIA@example.com']))->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 2);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'name' => 'Maria Antônia da Silva',
            'email' => 'maria@example.com',
            'password' => 'provisoria1',
            ...$overrides,
        ];
    }
}
