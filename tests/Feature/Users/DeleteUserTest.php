<?php

namespace Tests\Feature\Users;

use App\Enums\ContractStatus;
use App\Enums\PaymentMethod;
use App\Models\Contract;
use App\Models\Refund;
use App\Models\TripCost;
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
        $this->user = User::factory()->create(['name' => 'Maria Reis', 'email' => 'maria@example.com']);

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

    public function test_user_who_sold_is_only_blocked(): void
    {
        // Um contrato cancelado também é histórico.
        $contract = Contract::factory()->for($this->user, 'seller')->create(['status' => ContractStatus::Canceled]);

        $this->delete("/users/{$this->user->id}?search=maria")
            ->assertRedirect('/users?search=maria')
            ->assertSessionHas('error', 'O usuário Maria Reis tem vendas, pagamentos, reembolsos ou custos registrados e não pode ser deletado. Para tirar o acesso, use "Bloquear usuário".');

        $this->post("/users/{$this->user->id}/block")->assertSessionHas('success');

        $this->delete("/users/{$this->user->id}")
            ->assertSessionHas('error', 'O usuário Maria Reis tem vendas, pagamentos, reembolsos ou custos registrados e não pode ser deletado. O acesso já está bloqueado.');

        $this->assertModelExists($this->user);
        $this->assertTrue($contract->refresh()->seller->is($this->user));
    }

    public function test_user_who_received_a_payment_is_only_blocked(): void
    {
        $payment = Contract::factory()->create()->payments()->sole();
        $payment->receive(PaymentMethod::Pix, $this->user);

        $this->delete("/users/{$this->user->id}")->assertSessionHas('error', 'O usuário Maria Reis tem vendas, pagamentos, reembolsos ou custos registrados e não pode ser deletado. Para tirar o acesso, use "Bloquear usuário".');
        $this->assertModelExists($this->user);
    }

    public function test_user_who_gave_a_refund_is_only_blocked(): void
    {
        Refund::factory()->for($this->user, 'refunder')->create();

        $this->delete("/users/{$this->user->id}")->assertSessionHas('error', 'O usuário Maria Reis tem vendas, pagamentos, reembolsos ou custos registrados e não pode ser deletado. Para tirar o acesso, use "Bloquear usuário".');
        $this->assertModelExists($this->user);
    }

    public function test_user_who_registered_a_cost_is_only_blocked(): void
    {
        TripCost::factory()->for($this->user, 'creator')->create();

        $this->delete("/users/{$this->user->id}")->assertSessionHas('error', 'O usuário Maria Reis tem vendas, pagamentos, reembolsos ou custos registrados e não pode ser deletado. Para tirar o acesso, use "Bloquear usuário".');
        $this->assertModelExists($this->user);
    }

    public function test_user_can_be_deleted_after_their_only_sale(): void
    {
        $contract = Contract::factory()->for($this->user, 'seller')->create();
        Contract::factory()->for($this->admin, 'seller')->create();

        $this->delete("/contracts/{$contract->id}")->assertSessionHas('success');
        $this->delete("/users/{$this->user->id}")->assertSessionHas('success', 'Usuário deletado.');

        $this->assertModelMissing($this->user);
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
