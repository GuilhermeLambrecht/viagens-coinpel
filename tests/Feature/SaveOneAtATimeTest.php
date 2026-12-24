<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Models\Contract;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

        $this->put("/contracts/{$contract->id}", ['status' => 'paid'])->assertServerError();
        $this->assertSame(ContractStatus::Pending, $contract->refresh()->status);

        // Abrir uma página não espera ninguém.
        $this->get('/contracts')->assertOk();

        $other->rollBack();
        $other->disconnect();

        $this->put("/contracts/{$contract->id}", ['status' => 'paid'])->assertSessionHasNoErrors();
        $this->assertSame(ContractStatus::Paid, $contract->refresh()->status);
    }

    public function test_the_record_is_checked_as_it_is_after_the_wait(): void
    {
        $contract = Contract::factory()->create();

        $this->duringTheWait(fn () => Contract::query()->update(['status' => ContractStatus::Canceled]));

        $this->put("/contracts/{$contract->id}", ['status' => 'paid'])->assertSessionHasErrors('status');
        $this->assertSame(ContractStatus::Canceled, $contract->refresh()->status);
    }

    public function test_two_administrators_cannot_block_each_other_at_the_same_time(): void
    {
        $other = User::factory()->create();

        $this->duringTheWait(fn () => User::query()->whereKey($this->user->id)->update(['blocked_at' => now()]));

        $this->post("/users/{$other->id}/block")->assertRedirect('/login');
        $this->assertFalse($other->refresh()->isBlocked());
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
