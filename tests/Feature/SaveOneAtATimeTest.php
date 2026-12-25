<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Models\Activity;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SaveOneAtATimeTest extends TestCase
{
    use RefreshDatabase;

    private const LOCK = 'select pg_advisory_xact_lock(1)';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_saving_waits_for_whoever_is_already_saving(): void
    {
        $contract = Contract::factory()->create();

        // Outra pessoa, em outra conexão, ainda não terminou de salvar.
        config(['database.connections.other' => config('database.connections.pgsql')]);
        $other = DB::connection('other');
        $other->beginTransaction();
        $other->select(self::LOCK);

        // Em vez de esperar para sempre, o teste desiste logo.
        DB::statement("set local lock_timeout = '100ms'");

        $this->put("/contracts/{$contract->id}", ['status' => 'canceled'])->assertServerError();
        $this->assertSame(ContractStatus::Pending, $contract->refresh()->status);

        // Abrir uma página não espera ninguém.
        $this->get('/contracts')->assertOk();

        $other->rollBack();
        $other->disconnect();

        $this->put("/contracts/{$contract->id}", ['status' => 'canceled'])->assertSessionHasNoErrors();
        $this->assertSame(ContractStatus::Canceled, $contract->refresh()->status);
    }

    public function test_the_record_is_checked_as_it_is_after_the_wait(): void
    {
        $contract = Contract::factory()->create();

        $this->duringTheWait(fn () => Contract::query()->update(['status' => ContractStatus::Canceled]));

        $this->put("/contracts/{$contract->id}", ['status' => 'pending'])->assertSessionHasErrors('status');
        $this->assertSame(ContractStatus::Canceled, $contract->refresh()->status);
    }

    public function test_two_people_cannot_receive_the_same_payment(): void
    {
        $payment = Contract::factory()->create()->payments()->sole();
        $first = User::factory()->create();

        $this->duringTheWait(fn () => Payment::query()->whereKey($payment->id)->update(['received_at' => now(), 'method' => 'cash', 'receiver_id' => $first->id]));

        $this->post("/payments/{$payment->id}/receipt", ['payment_method' => 'pix'])->assertSessionHas('error', Payment::NOT_COLLECTABLE);
        $this->assertTrue($payment->refresh()->receiver->is($first));
    }

    public function test_two_administrators_cannot_block_each_other_at_the_same_time(): void
    {
        $other = User::factory()->create();

        $this->duringTheWait(fn () => User::query()->whereKey($this->user->id)->update(['blocked_at' => now()]));

        $this->post("/users/{$other->id}/block")->assertRedirect('/login');
        $this->assertFalse($other->refresh()->isBlocked());
    }

    public function test_password_changed_during_the_wait_ends_the_session(): void
    {
        $contract = Contract::factory()->create();

        $this->post('/logout');
        $this->post('/login', ['email' => $this->user->email, 'password' => 'password'])->assertRedirect('/trips');
        $this->get('/contracts')->assertOk();

        $this->duringTheWait(fn () => User::query()->whereKey($this->user->id)->update(['password' => Hash::make('outra-senha-1')]));

        $this->put("/contracts/{$contract->id}", ['status' => 'canceled'])->assertRedirect('/login');
        $this->assertSame(ContractStatus::Pending, $contract->refresh()->status);
    }

    public function test_nothing_is_saved_by_halves_when_the_server_fails(): void
    {
        $trip = Trip::factory()->create();
        $activities = Activity::count();

        Contract::creating(fn () => throw new RuntimeException('Falha no meio da venda.'));

        $response = $this->post('/contracts', [
            'new_client' => '1',
            ...Client::factory()->raw(['name' => 'Ana Paula', 'state' => 'RS']),
            'purchase' => (string) $trip->id,
            'due_dates' => [today()->format('Y-m-d')],
        ]);

        $this->assertSame('Falha no meio da venda.', $response->assertServerError()->exception->getMessage());

        $this->assertDatabaseEmpty('clients');
        $this->assertSame($activities, Activity::count());
    }

    /**
     * O que outra pessoa salvou enquanto esta esperava a vez.
     */
    private function duringTheWait(callable $change): void
    {
        DB::listen(function (QueryExecuted $query) use ($change) {
            if (str_contains($query->sql, 'pg_advisory_xact_lock')) {
                $change();
            }
        });
    }
}
