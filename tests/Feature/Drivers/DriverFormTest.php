<?php

namespace Tests\Feature\Drivers;

use App\Enums\LicenseCategory;
use App\Enums\State;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DriverFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-22 10:00');
        $this->actingAs(User::factory()->create());

        Http::fake(['viacep.com.br/ws/96015190/json/' => Http::response(['localidade' => 'Pelotas', 'uf' => 'RS'])]);
    }

    public function test_drawer_has_the_figma_fields(): void
    {
        $this->get('/drivers/create')->assertOk()->assertSeeInOrder([
            'role="dialog"',
            'Dados pessoais', 'Nome completo:', 'Data de nascimento:', 'Matrícula:', 'CPF:', 'RG:',
            'Endereço', 'CEP:', 'Logradouro:', 'Número:', 'Cidade:', 'Estado:',
            'Contato', 'Email:', 'Telefone:',
            'CNH', 'Categoria:', 'Número da CNH:', 'Validade:',
            'Finalizar cadastro', 'Cancelar',
        ], false);
    }

    public function test_driver_is_created_and_punctuation_is_removed(): void
    {
        $this->post('/drivers', $this->validData())
            ->assertRedirect('/drivers')
            ->assertSessionHas('success', 'Motorista cadastrado.');

        $driver = Driver::sole();

        $this->assertSame('2000-10-06', $driver->birth_date->toDateString());
        $this->assertSame('04824710006', $driver->cpf);
        $this->assertSame('048.247.100-06', $driver->formattedCpf());
        $this->assertSame('96015190', $driver->zip_code);
        $this->assertSame('53984492078', $driver->phone);
        $this->assertSame('(53) 984492078', $driver->formattedPhone());
        $this->assertSame('amanda.siq@example.com', $driver->email);
        $this->assertSame(State::RS, $driver->state);
        $this->assertSame(LicenseCategory::D, $driver->license_category);
    }

    public function test_license_is_valid_until_the_last_day_of_the_month(): void
    {
        $this->post('/drivers', $this->validData(['license_expiry' => '02/28']));

        $this->assertSame('2028-02-29', Driver::sole()->license_expires_at->toDateString());
    }

    public function test_license_year_can_have_four_digits(): void
    {
        $this->post('/drivers', $this->validData(['license_expiry' => '08/2029']))->assertSessionHasNoErrors();

        $this->assertSame('2029-08-31', Driver::sole()->license_expires_at->toDateString());

        $this->post('/drivers', $this->validData(['license_expiry' => '08/1929']))->assertSessionHasErrors('license_expiry');
    }

    public function test_all_fields_are_required(): void
    {
        $this->post('/drivers', ['has_license' => '1'])->assertSessionHasErrors([
            'name', 'birth_date', 'registration_number', 'cpf', 'rg', 'zip_code', 'street', 'street_number', 'city', 'state', 'email', 'phone',
            'license_category', 'license_number', 'license_expiry',
        ]);
    }

    #[TestWith(['cpf', '048.247.100-07', 'Informe um CPF válido.'])]
    #[TestWith(['cpf', '111.111.111-11', 'Informe um CPF válido.'])]
    #[TestWith(['zip_code', '9601519', 'Informe um CEP com 8 números.'])]
    #[TestWith(['zip_code', '96015-19a', 'Informe um CEP com 8 números.'])]
    #[TestWith(['phone', '984492078', 'Informe um telefone com DDD, como (53) 984492078.'])]
    #[TestWith(['phone', '(53) 62251234', 'Informe um telefone com DDD, como (53) 984492078.'], 'nem fixo nem celular')]
    #[TestWith(['birth_date', '2008-12-23', 'O motorista precisa ter pelo menos 18 anos.'])]
    #[TestWith(['birth_date', '2000-02-31', 'Informe uma data de nascimento válida.'])]
    #[TestWith(['state', 'XX', 'Escolha uma opção válida no campo estado.'])]
    #[TestWith(['license_category', 'Z', 'Escolha uma opção válida no campo categoria.'])]
    #[TestWith(['license_number', '1548245', 'Informe os 11 números da CNH.'])]
    #[TestWith(['license_expiry', '13/30', 'Informe o mês e o ano, como 08/30.'])]
    #[TestWith(['license_expiry', '11/26', 'Esta CNH está vencida.'])]
    public function test_invalid_values_are_rejected(string $field, string $value, string $message): void
    {
        $this->post('/drivers', $this->validData([$field => $value]))->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseEmpty('drivers');
    }

    public function test_driver_is_accepted_on_the_18th_birthday(): void
    {
        $this->post('/drivers', $this->validData(['birth_date' => '2008-12-22', 'license_category' => 'B']))->assertSessionHasNoErrors();
    }

    #[TestWith(['D'])]
    #[TestWith(['E'])]
    #[TestWith(['AD'])]
    #[TestWith(['AE'])]
    public function test_bus_license_requires_21_years(string $category): void
    {
        $this->post('/drivers', $this->validData(['birth_date' => '2005-12-23', 'license_category' => $category]))
            ->assertSessionHasErrors(['license_category' => 'Para a categoria D ou E, o motorista precisa ter pelo menos 21 anos.']);

        $this->assertDatabaseEmpty('drivers');

        $this->post('/drivers', $this->validData(['birth_date' => '2005-12-22', 'license_category' => $category]))->assertSessionHasNoErrors();
    }

    #[TestWith(['A'])]
    #[TestWith(['B'])]
    #[TestWith(['C'])]
    #[TestWith(['AB'])]
    #[TestWith(['AC'])]
    public function test_other_licenses_only_require_18_years(string $category): void
    {
        $this->post('/drivers', $this->validData(['birth_date' => '2008-12-22', 'license_category' => $category]))->assertSessionHasNoErrors();
    }

    public function test_age_for_a_bus_is_not_checked_without_a_license_or_a_valid_date(): void
    {
        $this->post('/drivers', $this->validData(['birth_date' => '2000-02-31']))
            ->assertSessionHasErrors('birth_date')
            ->assertSessionDoesntHaveErrors('license_category');

        $this->post('/drivers', $this->validData(['birth_date' => '2008-12-22', 'has_license' => '0']))->assertSessionHasNoErrors();
    }

    public function test_license_expiring_this_month_is_accepted(): void
    {
        $this->post('/drivers', $this->validData(['license_expiry' => '12/26']))->assertSessionHasNoErrors();
    }

    public function test_landline_is_accepted(): void
    {
        $this->post('/drivers', $this->validData(['phone' => '(53) 32251234']))->assertSessionHasNoErrors();
    }

    public function test_country_code_is_taken_out_of_the_phone(): void
    {
        $this->post('/drivers', $this->validData(['phone' => '+55 (53) 98449-2078']))->assertSessionHasNoErrors();

        $this->assertSame('53984492078', Driver::sole()->phone);
    }

    public function test_registration_cpf_email_and_license_cannot_be_repeated(): void
    {
        Driver::factory()->create([
            'registration_number' => '123456', 'cpf' => '04824710006', 'email' => 'amanda.siq@example.com', 'license_number' => '12345678900',
        ]);

        $this->post('/drivers', $this->validData())->assertSessionHasErrors([
            'registration_number' => 'O campo matrícula já está em uso em outro cadastro.', 'cpf', 'email', 'license_number',
        ]);
    }

    public function test_driver_without_a_license_is_saved_with_the_license_fields_empty(): void
    {
        $driver = Driver::factory()->create();

        $this->put("/drivers/{$driver->id}", $this->validData(['has_license' => '0']))->assertSessionHasNoErrors();

        $driver->refresh();

        $this->assertFalse($driver->hasLicense());
        $this->assertNull($driver->license_category);
        $this->assertNull($driver->license_expires_at);
        $this->assertMatchesRegularExpression('/value="0"\s+selected/', $this->get("/drivers/{$driver->id}/edit")->getContent());
    }

    public function test_drawer_opens_with_the_driver_data(): void
    {
        $driver = Driver::factory()->create(['cpf' => '04824710006', 'phone' => '53984492078', 'birth_date' => '2000-10-06', 'license_expires_at' => '2028-08-31']);

        $this->get("/drivers/{$driver->id}/edit")->assertOk()
            ->assertSee('value="048.247.100-06"', false)
            ->assertSee('value="(53) 984492078"', false)
            ->assertSee('value="2000-10-06"', false)
            ->assertSee('value="08/28"', false)
            ->assertSee('Salvar alterações');
    }

    public function test_driver_is_updated_and_returns_to_the_same_list(): void
    {
        $driver = Driver::factory()->create(['cpf' => '04824710006', 'registration_number' => '123456']);

        $this->put("/drivers/{$driver->id}?city=Pelotas&page=2", $this->validData(['city' => 'Rio Grande']))
            ->assertRedirect('/drivers?city=Pelotas&page=2')
            ->assertSessionHas('success', 'Motorista atualizado.');

        $this->assertSame('Rio Grande', $driver->refresh()->city);
    }

    public function test_expired_license_does_not_block_editing_other_fields(): void
    {
        $driver = Driver::factory()->create(['license_expires_at' => '2026-08-31']);

        $this->put("/drivers/{$driver->id}", $this->validData(['license_expiry' => '08/26']))->assertSessionHasNoErrors();
        $this->put("/drivers/{$driver->id}", $this->validData(['license_expiry' => '09/26']))->assertSessionHasErrors('license_expiry');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'name' => 'Amanda Siqueira',
            'birth_date' => '2000-10-06',
            'registration_number' => '123456',
            'cpf' => '048.247.100-06',
            'rg' => '2130204437',
            'zip_code' => '96015-190',
            'street' => 'Rua Major Cícero de Góes Monteiro',
            'street_number' => '1056',
            'city' => 'Pelotas',
            'state' => 'RS',
            'email' => 'Amanda.Siq@example.com',
            'phone' => '(53) 984492078',
            'has_license' => '1',
            'license_category' => 'D',
            'license_number' => '12345678900',
            'license_expiry' => '08/30',
            ...$overrides,
        ];
    }
}
