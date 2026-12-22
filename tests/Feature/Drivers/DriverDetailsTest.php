<?php

namespace Tests\Feature\Drivers;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_card_opens_the_details_with_the_figma_data(): void
    {
        $driver = Driver::factory()->create([
            'name' => 'Carlos Roberto', 'birth_date' => '1965-10-06', 'cpf' => '04824710006', 'rg' => '2130204437',
            'street_number' => '1056', 'phone' => '53984492078',
        ]);

        $this->get('/drivers')->assertSee('href="'.route('drivers.show', $driver).'"', false);

        $response = $this->get("/drivers/{$driver->id}")->assertOk();

        $drawer = strip_tags(strstr($response->getContent(), 'role="dialog"'));

        foreach ([
            'Foto de perfil', 'Atualizar foto',
            'Dados pessoais', 'Nome: Carlos Roberto', 'Data de nascimento: 06/10/1965', 'CPF: 048.247.100-06', 'RG: 2130204437',
            'Endereço', 'CEP: 96015190', 'Número: 1056', 'Cidade/Estado: Pelotas/RS',
            'Contato', 'Telefone: (53) 984492078',
        ] as $text) {
            $this->assertStringContainsString($text, preg_replace('/\s+/', ' ', $drawer));
        }
    }

    public function test_each_pencil_opens_the_form_in_its_section_and_keeps_the_list(): void
    {
        $driver = Driver::factory()->create();

        $response = $this->get("/drivers/{$driver->id}?city=Pelotas");

        foreach (['personal', 'address', 'contact'] as $section) {
            $response->assertSee("/drivers/{$driver->id}/edit?city=Pelotas#{$section}\"", false);
            $this->get("/drivers/{$driver->id}/edit")->assertSee("<section id=\"{$section}\"", false);
        }
    }

    public function test_unknown_driver_is_not_found(): void
    {
        $this->get('/drivers/999')->assertNotFound();
    }
}
