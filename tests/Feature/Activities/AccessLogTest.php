<?php

namespace Tests\Feature\Activities;

use App\Enums\ActivityAction;
use App\Enums\ActivityModule;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AccessLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_logging_in_and_out_is_recorded_once_each(): void
    {
        $user = User::factory()->create(['name' => 'Maria Reis']);

        $this->login($user->email)->assertRedirect('/trips');
        $this->post('/logout');

        $this->assertSame([
            [$user->id, 'Maria Reis', 'Entrou no sistema', null],
            [$user->id, 'Maria Reis', 'Saiu do sistema', null],
        ], $this->accesses());
        $this->assertSame(0, Activity::where('action', ActivityAction::Updated)->count());
    }

    #[TestWith(['maria@example.com'])]
    #[TestWith(['ninguem@example.com'])]
    public function test_wrong_attempt_records_the_typed_email_and_never_the_password(string $email): void
    {
        User::factory()->create(['email' => 'maria@example.com']);

        $this->login($email, 'senha-errada')->assertSessionHasErrors('email');

        $this->assertSame([[null, 'Não identificado', 'Tentou entrar no sistema', "E-mail ou senha incorretos. E-mail digitado: {$email}"]], $this->accesses());
        $this->assertStringNotContainsString('senha-errada', Activity::all()->toJson());
    }

    public function test_attempts_during_the_one_minute_block_do_not_fill_the_log(): void
    {
        foreach (range(1, 8) as $attempt) {
            $this->login('maria@example.com', 'errada');
        }

        $this->assertCount(5, $this->accesses());
    }

    public function test_blocked_user_is_identified_when_the_password_is_right(): void
    {
        $user = User::factory()->blocked()->create(['name' => 'Maria Reis']);

        $this->login($user->email)->assertSessionHasErrors('email');

        $this->assertSame([[$user->id, 'Maria Reis', 'Tentou entrar no sistema', 'Usuário bloqueado']], $this->accesses());
        $this->assertSame(ActivityAction::LoginFailed, Activity::where('module', ActivityModule::Access)->sole()->action);
    }

    public function test_first_access_records_the_new_password(): void
    {
        $user = User::factory()->withProvisionalPassword()->create(['name' => 'Maria Reis']);

        $this->actingAs($user)->put('/first-access', ['password' => 'minha-senha-1', 'password_confirmation' => 'minha-senha-1'])->assertRedirect('/trips');

        $activity = Activity::firstWhere('action', ActivityAction::Updated);

        $this->assertSame([$user->id, 'Editou o usuário Maria Reis', 'Dados alterados: Senha'], [$activity->user_id, $activity->description, $activity->details]);
    }

    public function test_api_access_is_recorded_as_such(): void
    {
        $user = User::factory()->create(['name' => 'Maria Reis']);
        $blocked = User::factory()->blocked()->create(['name' => 'João Alves']);
        $new = User::factory()->withProvisionalPassword()->create(['name' => 'Rita Souza']);

        $this->login($user->email, path: '/api/login')->assertOk();
        $this->login($blocked->email, path: '/api/login')->assertForbidden();
        $this->login($new->email, path: '/api/login')->assertForbidden();
        $this->login($user->email, 'errada', '/api/login')->assertUnprocessable();

        $this->assertSame([
            [$user->id, 'Maria Reis', 'Entrou no sistema', 'Pela API'],
            [$blocked->id, 'João Alves', 'Tentou entrar no sistema', "Pela API\nUsuário bloqueado"],
            [$new->id, 'Rita Souza', 'Tentou entrar no sistema', "Pela API\nSenha provisória ainda não trocada"],
            [null, 'Não identificado', 'Tentou entrar no sistema', "Pela API\nE-mail ou senha incorretos. E-mail digitado: {$user->email}"],
        ], $this->accesses());
    }

    private function login(string $email, string $password = 'password', string $path = '/login')
    {
        return $this->post($path, ['email' => $email, 'password' => $password]);
    }

    /**
     * @return list<array{?int, string, string, ?string}>
     */
    private function accesses(): array
    {
        return Activity::where('module', ActivityModule::Access)->orderBy('id')->get()
            ->map(fn (Activity $activity) => [$activity->user_id, $activity->user_name, $activity->description, $activity->details])
            ->all();
    }
}
