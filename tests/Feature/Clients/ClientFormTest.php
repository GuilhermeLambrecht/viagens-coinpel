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

        $this->actingAs(User::factory()->create());
    }

    public function test_client_is_created_and_punctuation_is_removed(): void
    {
        $this->post('/clients', $this->validData())
            ->assertRedirect('/clients')
            ->assertSessionHas('success', 'Cliente cadastrado.');

        $client = Client::sole();

        $this->assertSame('Ana Martins', $client->name);
        $this->assertSame('04824710006', $client->cpf);
        $this->assertSame('53984492078', $client->phone);
        $this->assertSame('ana.martins@example.com', $client->email);
        $this->assertSame('Pelotas', $client->city);
        $this->assertSame(State::RS, $client->state);
    }

    public function test_all_fields_are_required_except_the_email(): void
    {
        $this->post('/clients')
            ->assertSessionHasErrors(['name', 'cpf', 'phone', 'city', 'state'])
            ->assertSessionDoesntHaveErrors('email');
    }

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
        $client = Client::factory()->create(['cpf' => '04824710006', 'phone' => '53984492078', 'state' => State::SC]);

        $response = $this->get("/clients/{$client->id}/edit")->assertOk()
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
            'cpf' => '048.247.100-06',
            'phone' => '(53) 984492078',
            'email' => 'Ana.Martins@example.com',
            'city' => 'Pelotas',
            'state' => 'RS',
            ...$overrides,
        ];
    }
}
