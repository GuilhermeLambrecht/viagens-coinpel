<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Models\Contract;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Os contratos de quem já usava o sistema antes dos pagamentos.
 */
class PaymentsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_old_contract_gets_one_payment(): void
    {
        $this->travelTo('2026-12-23 10:00');

        $trip = Trip::factory()->create(['departure_at' => '2026-12-28 15:00', 'arrival_at' => '2026-12-28 22:00']);
        $contract = fn (ContractStatus $status, float $price) => Contract::factory()->for($trip)->create(['status' => $status, 'price' => $price]);

        [$paid, $pending, $canceled, $free] = [
            $contract(ContractStatus::Paid, 390),
            $contract(ContractStatus::Pending, 40.5),
            $contract(ContractStatus::Canceled, 95),
            $contract(ContractStatus::Pending, 0),
        ];

        DB::table('contracts')->update(['updated_at' => '2026-12-20 09:30:00']);

        $this->migrateAgain();

        $payment = $paid->payments()->sole();
        $this->assertSame(['390.00', '2026-12-28', '2026-12-20 09:30:00', null, null], [
            $payment->amount, $payment->due_date->toDateString(), $payment->received_at->toDateTimeString(), $payment->method, $payment->receiver_id,
        ]);

        $payment = $pending->payments()->sole();
        $this->assertSame(['40.50', '2026-12-28', false], [$payment->amount, $payment->due_date->toDateString(), $payment->isReceived()]);

        $this->assertSame([0, 0], [$canceled->payments()->count(), $free->payments()->count()]);

        // A situação já é a que os pagamentos dariam. Só o contrato gratuito, que não tem o que receber, passa a ser pago.
        $this->assertSame(['paid', 'pending', 'canceled', 'paid'], Contract::query()->orderBy('id')->toBase()->pluck('status')->all());
        $this->assertSame(['0.00'], Contract::query()->toBase()->distinct()->pluck('discount')->all());
        $this->assertSame(['2026-12-20 09:30:00'], Contract::query()->toBase()->distinct()->pluck('updated_at')->all());

        $this->actingAs(User::factory()->create());
        $this->get('/contracts')->assertOk()->assertSeeInOrder(['Pago', 'Pendente']);
        $this->get("/contracts/{$paid->id}/edit")->assertOk()->assertSee('Recebido em 20/12/2026');
    }

    public function test_paid_contract_without_a_date_does_not_become_a_debt(): void
    {
        $contract = Contract::factory()->create(['status' => ContractStatus::Paid]);
        DB::table('contracts')->update(['updated_at' => null]);

        $this->migrateAgain();

        $this->assertTrue($contract->payments()->sole()->isReceived());
    }

    private function migrateAgain(): void
    {
        $migration = require database_path('migrations/2026_12_25_180000_create_payments_table.php');

        $migration->down();
        $migration->up();
    }
}
