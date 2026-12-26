<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Models\Contract;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Trip;
use App\Models\TripCost;
use App\Models\User;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * O que o banco garante sozinho, mesmo que uma tela deixe passar.
 */
class DatabaseRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_has_only_one_contract_that_is_not_canceled_in_each_trip(): void
    {
        $contract = Contract::factory()->create();
        $sameSale = $contract->only('client_id', 'trip_id');

        $this->assertDatabaseRefuses(fn () => Contract::factory()->create($sameSale), UniqueConstraintViolationException::class);
        $this->assertDatabaseRefuses(fn () => Contract::factory()->create([...$sameSale, 'status' => ContractStatus::Paid]), UniqueConstraintViolationException::class);

        Contract::factory()->create([...$sameSale, 'status' => ContractStatus::Canceled]);
        $contract->update(['status' => ContractStatus::Canceled]);
        Contract::factory()->create($sameSale);

        $this->assertDatabaseCount('contracts', 3);
    }

    #[TestWith(['clients', Contract::class, 'client_id'])]
    #[TestWith(['trips', Contract::class, 'trip_id'])]
    #[TestWith(['packages', Contract::class, 'package_id'])]
    #[TestWith(['users', Contract::class, 'seller_id'])]
    #[TestWith(['contracts', Payment::class, 'contract_id'])]
    #[TestWith(['users', Payment::class, 'receiver_id'])]
    #[TestWith(['contracts', Refund::class, 'contract_id'])]
    #[TestWith(['users', Refund::class, 'refunder_id'])]
    #[TestWith(['trips', Package::class, 'trip_id'])]
    #[TestWith(['trips', TripCost::class, 'trip_id'])]
    #[TestWith(['users', TripCost::class, 'creator_id'])]
    #[TestWith(['vehicles', Trip::class, 'vehicle_id'])]
    #[TestWith(['drivers', Trip::class, 'driver_id'])]
    public function test_what_is_in_use_cannot_be_deleted(string $table, string $usedBy, string $column): void
    {
        $record = $usedBy::factory()->create(match ($column) {
            'package_id' => ['package_id' => Package::factory()],
            'seller_id' => ['seller_id' => User::factory()],
            'receiver_id' => ['receiver_id' => User::factory()],
            default => [],
        });

        $this->assertDatabaseRefuses(fn () => DB::table($table)->where('id', $record->{$column})->delete(), QueryException::class);

        $this->assertModelExists($record);
        $this->assertDatabaseHas($table, ['id' => $record->{$column}]);
    }

    public function test_contract_with_a_received_payment_cannot_be_deleted(): void
    {
        $contract = Contract::factory()->create(['status' => ContractStatus::Paid]);

        $this->assertDatabaseRefuses(fn () => $contract->delete(), QueryException::class);

        $this->assertModelExists($contract);
        $this->assertSame(1, $contract->payments()->count());
    }

    public function test_contract_is_refunded_only_once(): void
    {
        $refund = Refund::factory()->create();

        $this->assertDatabaseRefuses(fn () => Refund::factory()->for($refund->contract)->create(), UniqueConstraintViolationException::class);
        $this->assertSame(1, Refund::count());
    }

    /**
     * Sem o valor inicial, os contratos de antes da multa ficariam fora do filtro "A reembolsar".
     */
    public function test_contract_that_does_not_say_the_fee_has_none(): void
    {
        $contract = Contract::factory()->create();
        $row = Arr::except((array) DB::table('contracts')->find($contract->id), ['id', 'cancellation_fee']);

        $id = DB::table('contracts')->insertGetId(['status' => 'canceled'] + $row);

        $this->assertSame('0.00', Contract::find($id)->cancellation_fee);
    }

    /**
     * A transação própria permite continuar o teste depois do erro.
     *
     * @param  class-string<QueryException>  $exception
     */
    private function assertDatabaseRefuses(Closure $change, string $exception): void
    {
        $this->assertThrows(fn () => DB::transaction($change), $exception);
    }
}
