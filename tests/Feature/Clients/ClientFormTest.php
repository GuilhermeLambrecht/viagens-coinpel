<?php

namespace Tests\Feature\Clients;

use App\Enums\State;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ClientFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->actingAs(User::factory()->create());
    }

    public function test_client_is_created_and_punctuation_is_removed(): void
    {
        $this->post('/clients', $this->validData())
            ->assertRedirect('/clients')
            ->assertSessionHas('success', 'Cliente cadastrado.');

        $client = Client::sole();

        $this->assertSame('Ana Martins', $client->name);
        $this->assertSame('1991-03-14', $client->birth_date->toDateString());
        $this->assertSame('04824710006', $client->cpf);
        $this->assertSame('53984492078', $client->phone);
        $this->assertSame('ana.martins@example.com', $client->email);
        $this->assertSame('Pelotas', $client->city);
        $this->assertSame(State::RS, $client->state);
    }

    public function test_all_fields_are_required_except_the_email(): void
    {
        $this->post('/clients')
            ->assertSessionHasErrors(['name', 'birth_date', 'cpf', 'phone', 'city', 'state'])
            ->assertSessionDoesntHaveErrors('email');
    }

    #[TestWith(['birth_date', '2026-12-24', 'Informe uma data de nascimento válida.'], 'amanhã')]
    #[TestWith(['birth_date', '1900-01-01', 'Informe uma data de nascimento válida.'])]
    #[TestWith(['birth_date', '2001-02-29', 'Informe uma data de nascimento válida.'])]
    #[TestWith(['birth_date', '14/03/1991', 'Informe uma data de nascimento válida.'])]
    #[TestWith(['cpf', '048.247.100-07', 'Informe um CPF válido.'])]
    #[TestWith(['phone', '984492078', 'Informe um telefone com DDD, como (53) 984492078.'])]
    #[TestWith(['phone', '(53) 62251234', 'Informe um telefone com DDD, como (53) 984492078.'], 'nem fixo nem celular')]
    #[TestWith(['email', 'ana.martins', 'O campo e-mail deve ser um endereço de e-mail válido.'])]
    #[TestWith(['state', 'XX', 'Escolha uma opção válida no campo estado.'])]
    public function test_invalid_values_are_rejected(string $field, string $value, string $message): void
    {
        $this->post('/clients', $this->validData([$field => $value]))->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseEmpty('clients');
    }

    #[TestWith(['2026-12-23'], 'nasceu hoje')]
    #[TestWith(['1900-01-02'])]
    public function test_client_can_be_of_any_age(string $birthDate): void
    {
        $this->post('/clients', $this->validData(['birth_date' => $birthDate]))->assertSessionHasNoErrors();

        $this->assertSame($birthDate, Client::sole()->birth_date->toDateString());
    }

    public function test_client_from_before_the_birth_date_has_to_inform_it_on_the_next_edit(): void
    {
        $client = Client::factory()->create(['birth_date' => null]);

        $this->get("/clients/{$client->id}/edit")->assertOk()->assertSee('Data de nascimento');

        $this->put("/clients/{$client->id}", $this->validData(['birth_date' => '']))->assertSessionHasErrors(['birth_date' => 'O campo data de nascimento é obrigatório.']);
        $this->put("/clients/{$client->id}", $this->validData())->assertSessionHasNoErrors();

        $this->assertSame('1991-03-14', $client->fresh()->birth_date->toDateString());
    }

    #[TestWith(['+55 53 98449-2078', '53984492078'])]
    #[TestWith(['55 (53) 98449-2078', '53984492078'])]
    #[TestWith(['+55 53 3225-1234', '5332251234'])]
    #[TestWith(['55 53 3225-1234', '5332251234'])]
    #[TestWith(['+55 98 3225-1234', '9832251234'])]
    #[TestWith(['+55 55 98449-2078', '55984492078'])]
    #[TestWith(['(55) 98449-2078', '55984492078'], 'DDD 55, de Santa Maria')]
    #[TestWith(['(55) 3225-1234', '5532251234'], 'telefone fixo com o DDD 55')]
    public function test_country_code_is_taken_out_of_the_phone(string $typed, string $saved): void
    {
        $this->post('/clients', $this->validData(['phone' => $typed]))->assertSessionHasNoErrors();

        $this->assertSame($saved, Client::sole()->phone);
    }

    #[TestWith(['(05) 398449207'])]
    #[TestWith(['(50) 98449-2078'])]
    #[TestWith(['+1 53 98449-2078'])]
    #[TestWith(['55 98449 20789'], 'DDD 55 com um número a mais, e não o DDD 98')]
    public function test_phone_without_a_real_area_code_is_rejected(string $phone): void
    {
        $this->post('/clients', $this->validData(['phone' => $phone]))->assertSessionHasErrors('phone');
    }

    public function test_cpf_cannot_be_repeated_but_a_family_can_share_the_email(): void
    {
        Client::factory()->create(['cpf' => '04824710006', 'email' => 'ana.martins@example.com']);

        $this->post('/clients', $this->validData())
            ->assertSessionHasErrors(['cpf' => 'O campo CPF já está em uso em outro cadastro.'])
            ->assertSessionDoesntHaveErrors('email');

        $this->post('/clients', $this->validData(['cpf' => '529.982.247-25']))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('clients', 2);
    }

    public function test_drawer_opens_with_the_client_data(): void
    {
        $client = Client::factory()->create(['birth_date' => '1991-03-14', 'cpf' => '04824710006', 'phone' => '53984492078', 'state' => State::SC]);

        $response = $this->get("/clients/{$client->id}/edit")->assertOk()
            ->assertSee('value="1991-03-14"', false)
            ->assertSee('value="048.247.100-06"', false)
            ->assertSee('value="(53) 984492078"', false)
            ->assertSee('Salvar alterações');

        $this->assertMatchesRegularExpression('/value="SC"\s+selected/', $response->getContent());
    }

    public function test_client_is_updated_and_returns_to_the_same_list(): void
    {
        $client = Client::factory()->create(['cpf' => '04824710006', 'email' => 'antigo@example.com']);

        $this->put("/clients/{$client->id}?city=Pelotas&page=2", $this->validData(['city' => 'Rio Grande', 'email' => '']))
            ->assertRedirect('/clients?city=Pelotas&page=2')
            ->assertSessionHas('success', 'Cliente atualizado.');

        $client->refresh();

        $this->assertSame('Rio Grande', $client->city);
        $this->assertNull($client->email);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'name' => 'Ana Martins',
            'birth_date' => '1991-03-14',
            'cpf' => '048.247.100-06',
            'phone' => '(53) 984492078',
            'email' => 'Ana.Martins@example.com',
            'city' => 'Pelotas',
            'state' => 'RS',
            ...$overrides,
        ];
    }
}
