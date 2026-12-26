<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\PaymentMethod;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Driver;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Trip;
use App\Models\TripCost;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Duas pessoas com o mesmo cadastro aberto: quem salva por último não desfaz o que a outra mudou.
 */
class OutdatedFormTest extends TestCase
{
    use RefreshDatabase;

    private const OUTDATED = 'Este cadastro mudou enquanto a página estava aberta, e nada foi salvo. Confira os dados atuais e, se ainda precisar, faça a sua mudança de novo.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /**
     * @param  class-string<Model>  $model
     * @param  array<string, string>  $change
     */
    #[DataProvider('forms')]
    public function test_form_opened_before_someone_elses_change_is_not_saved(string $module, string $model, array $change, string $current): void
    {
        $record = $model::factory()->create();
        $page = "/{$module}/{$record->id}/edit?search=ana";
        $version = $this->versionOn($page);

        $record->update($change);
        $saved = $record->fresh()->getAttributes();

        $this->from($page)->put("/{$module}/{$record->id}", ['version' => $version, 'name' => 'Nome antigo', 'status' => 'canceled'])
            ->assertRedirect($page)
            ->assertSessionHas('error', self::OUTDATED)
            ->assertSessionHasNoErrors();

        $this->assertSame($saved, $record->fresh()->getAttributes());
        $this->get($page)->assertSee(self::OUTDATED)->assertSee($current, false)->assertDontSee('Nome antigo');
        $this->assertNotSame($version, $this->versionOn($page));
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('forms')]
    public function test_form_is_accepted_while_nothing_changed(string $module, string $model): void
    {
        $record = $model::factory()->create();
        $page = "/{$module}/{$record->id}/edit";

        // Chega até a conferência dos campos, que aqui estão vazios.
        $this->from($page)->put("/{$module}/{$record->id}", ['version' => $this->versionOn($page)])
            ->assertSessionHasErrors()
            ->assertSessionMissing('error');
    }

    public function test_the_same_person_saves_twice_in_a_row(): void
    {
        $client = Client::factory()->create();
        $page = "/clients/{$client->id}/edit";

        foreach (['Ana Paula', 'Ana Martins'] as $name) {
            $this->put("/clients/{$client->id}", [...$client->toArray(), 'name' => $name, 'version' => $this->versionOn($page)])->assertSessionHas('success');
            $this->assertSame($name, $client->refresh()->name);
        }
    }

    public function test_change_made_while_an_error_was_being_corrected_is_noticed(): void
    {
        $client = Client::factory()->create();
        $page = "/clients/{$client->id}/edit";
        $version = $this->versionOn($page);

        $this->from($page)->put("/clients/{$client->id}", ['version' => $version, 'name' => ''])->assertSessionHasErrors('name');
        $client->update(['phone' => '53988887777']);

        // A página volta com o que foi digitado, então continua valendo a versão que a pessoa viu.
        $this->assertSame($version, $this->versionOn($page));
        $this->from($page)->put("/clients/{$client->id}", [...$client->toArray(), 'phone' => '53911112222', 'version' => $version])->assertSessionHas('error', self::OUTDATED);

        $this->assertSame('53988887777', $client->refresh()->phone);
    }

    public function test_new_password_counts_as_a_change(): void
    {
        $user = User::factory()->create();
        $page = "/users/{$user->id}/edit";
        $version = $this->versionOn($page);

        $this->travel(1)->minutes();
        $user->update(['password' => 'outra-senha-1']);

        $this->from($page)->put("/users/{$user->id}", ['version' => $version, 'name' => 'Maria', 'email' => $user->email])->assertSessionHas('error', self::OUTDATED);
    }

    public function test_payment_received_by_someone_else_counts_as_a_change_in_the_contract(): void
    {
        $contract = Contract::factory()->create(['price' => 100]);
        Payment::factory()->for($contract)->create();
        $page = "/contracts/{$contract->id}/edit";
        $version = $this->versionOn($page);

        // Ainda falta uma parcela, então a situação continua a mesma.
        $this->travel(1)->minutes();
        $contract->payments->first()->receive(PaymentMethod::Pix, User::factory()->create());

        $this->from($page)->put("/contracts/{$contract->id}", ['version' => $version, 'status' => 'canceled'])->assertSessionHas('error', self::OUTDATED);
        $this->assertSame(ContractStatus::Pending, $contract->refresh()->status);
    }

    public function test_new_record_has_no_version(): void
    {
        foreach (['clients', 'contracts', 'drivers', 'packages', 'trips', 'users', 'vehicles'] as $module) {
            $this->get("/{$module}/create")->assertOk()->assertDontSee('name="version"', false);
        }
    }

    /**
     * O módulo, o que outra pessoa mudou e como isso aparece na página.
     *
     * @return array<string, array{string, class-string<Model>, array<string, string>, string}>
     */
    public static function forms(): array
    {
        return [
            'cliente' => ['clients', Client::class, ['phone' => '53988887777'], 'value="(53) 988887777"'],
            'contrato' => ['contracts', Contract::class, ['status' => 'paid'], '<option value="paid" selected'],
            'custo' => ['costs', TripCost::class, ['amount' => '95.50'], 'value="R$ 95,50"'],
            'motorista' => ['drivers', Driver::class, ['street' => 'Rua Nova'], 'value="Rua Nova"'],
            'pacote' => ['packages', Package::class, ['price' => '95.50'], 'value="R$ 95,50"'],
            'viagem' => ['trips', Trip::class, ['origin' => 'Rio Grande'], 'value="Rio Grande"'],
            'usuário' => ['users', User::class, ['email' => 'novo@example.com'], 'value="novo@example.com"'],
            'veículo' => ['vehicles', Vehicle::class, ['name' => 'Ônibus novo'], 'value="Ônibus novo"'],
        ];
    }

    private function versionOn(string $page): string
    {
        $found = preg_match('/name="version" value="(\w{32})"/', $this->get($page)->assertOk()->getContent(), $matches);

        $this->assertSame(1, $found, "A página {$page} não tem a versão do cadastro.");

        return $matches[1];
    }
}
