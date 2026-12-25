<?php

namespace Tests\Feature\Contracts;

use App\Enums\ContractStatus;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DeleteContractTest extends TestCase
{
    use RefreshDatabase;

    private Contract $contract;

    protected function setUp(): void
    {
        parent::setUp();

        $package = Package::factory()->for(Trip::factory()->state(['name' => 'ChocoFest']))->create(['name' => 'ChocoFest com hotel']);

        $this->contract = Contract::factory()
            ->for(Client::factory()->state(['name' => 'Ana Paula Martins']))
            ->for($package->trip)
            ->for($package)
            ->create();

        $this->actingAs(User::factory()->create());
    }

    public function test_contract_is_deleted_and_the_rest_stays(): void
    {
        $this->delete("/contracts/{$this->contract->id}?status=pending")
            ->assertRedirect('/contracts?status=pending')
            ->assertSessionHas('success', 'Contrato deletado.');

        $this->assertModelMissing($this->contract);
        $this->assertModelExists($this->contract->client);
        $this->assertModelExists($this->contract->trip);
        $this->assertModelExists($this->contract->package);
    }

    public function test_canceled_contract_stays_as_history(): void
    {
        $this->contract->update(['status' => ContractStatus::Canceled]);

        $this->delete("/contracts/{$this->contract->id}?status=paid")
            ->assertRedirect('/contracts?status=paid')
            ->assertSessionHas('error', 'O contrato de Ana Paula Martins na viagem ChocoFest foi cancelado e fica guardado como histórico.');

        $this->assertModelExists($this->contract);
    }

    public function test_contract_with_a_received_payment_is_not_deleted(): void
    {
        // Um só já basta, mesmo que ainda falte o resto.
        $payment = Payment::factory()->received()->for($this->contract)->create();

        $this->delete("/contracts/{$this->contract->id}")
            ->assertSessionHas('error', 'O contrato de Ana Paula Martins na viagem ChocoFest tem pagamento recebido e não pode ser deletado. Se o cliente desistiu, mude a situação para "Cancelado".');

        $this->assertModelExists($this->contract);
        $this->assertSame(2, $this->contract->payments()->count());

        // Depois de desfazer um engano, dá para deletar, e o log conta as duas coisas.
        $this->delete("/payments/{$payment->id}/receipt")->assertSessionHas('success');
        $this->delete("/contracts/{$this->contract->id}")->assertSessionHas('success', 'Contrato deletado.');

        $this->assertModelMissing($this->contract);
        $this->assertDatabaseEmpty('payments');
    }

    public function test_free_contract_can_be_deleted_because_nothing_was_received(): void
    {
        $free = Contract::factory()->create(['price' => 0, 'status' => ContractStatus::Paid]);

        $this->delete("/contracts/{$free->id}")->assertSessionHas('success', 'Contrato deletado.');
    }

    #[TestWith(['clients', 'client_id', 'O cliente Ana Paula Martins tem contratos e não pode ser deletado.'])]
    #[TestWith(['trips', 'trip_id', 'A viagem ChocoFest tem contratos e não pode ser deletada.'])]
    #[TestWith(['packages', 'package_id', 'O pacote ChocoFest com hotel tem contratos e não pode ser deletado.'])]
    public function test_client_trip_and_package_with_contracts_are_not_deleted(string $module, string $column, string $message): void
    {
        // Um contrato cancelado também é histórico.
        $this->contract->update(['status' => ContractStatus::Canceled]);

        $this->followingRedirects()->delete("/{$module}/{$this->contract->{$column}}")->assertSee($message);

        $this->assertDatabaseHas($module, ['id' => $this->contract->{$column}]);
    }

    public function test_client_and_package_can_be_deleted_after_their_contract(): void
    {
        $this->contract->delete();

        $this->delete("/clients/{$this->contract->client_id}")->assertSessionHas('success');
        $this->delete("/packages/{$this->contract->package_id}")->assertSessionHas('success');

        $this->assertDatabaseEmpty('clients');
        $this->assertDatabaseEmpty('packages');
    }

    public function test_confirmation_tells_which_contract_will_be_deleted(): void
    {
        $this->get('/contracts/create')->assertDontSee('aria-label="Deletar contrato"', false);
        $this->get("/contracts/{$this->contract->id}/edit")
            ->assertSee('aria-label="Deletar contrato"', false)
            ->assertSee('Ana Paula Martins na viagem ChocoFest');
    }

    public function test_visitors_cannot_see_or_delete(): void
    {
        $this->post('/logout');

        $this->get('/contracts')->assertRedirect('/login');
        $this->delete("/contracts/{$this->contract->id}")->assertRedirect('/login');
        $this->assertModelExists($this->contract);
    }
}
