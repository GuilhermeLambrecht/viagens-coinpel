<?php

namespace Tests\Feature\Vehicles;

use App\Enums\SeatType;
use App\Enums\VehicleType;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class VehicleListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_list_has_the_figma_columns(): void
    {
        Vehicle::factory()->create([
            'prefix' => 202, 'plate' => 'IVS2622', 'model' => 'Marcopolo', 'chassis' => 'Scania',
            'type' => VehicleType::Coach, 'capacity' => 45, 'year' => 2006,
        ]);

        $this->get('/vehicles')->assertOk()
            ->assertSeeInOrder(['Prefixo', 'Placa', 'Modelo', 'Chassi', 'Tipo de veículo', 'Capacidade', 'Ano'])
            ->assertSeeInOrder(['202', 'IVS-2622', 'Marcopolo', 'Scania', 'Ônibus', '45', '2006']);
    }

    public function test_vehicles_are_ordered_by_prefix_as_a_number(): void
    {
        Vehicle::factory()->create(['prefix' => 1000, 'model' => 'Terceiro']);
        Vehicle::factory()->create(['prefix' => 99, 'model' => 'Primeiro']);
        Vehicle::factory()->create(['prefix' => 202, 'model' => 'Segundo']);

        $this->get('/vehicles')->assertSeeInOrder(['Primeiro', 'Segundo', 'Terceiro']);
    }

    #[TestWith(['202'])]
    #[TestWith(['ivs-2622'])]
    #[TestWith(['IVS2622'])]
    #[TestWith(['onibus trucado'])]
    #[TestWith(['marcopolo'])]
    #[TestWith(['scania'])]
    public function test_search_finds_by_prefix_plate_name_model_or_chassis(string $search): void
    {
        Vehicle::factory()->create(['prefix' => 202, 'plate' => 'IVS2622', 'name' => 'Ônibus Trucado 125', 'model' => 'Marcopolo', 'chassis' => 'Scania']);
        Vehicle::factory()->create(['prefix' => 305, 'plate' => 'QWE9A87', 'name' => 'Van 7', 'model' => 'Sprinter', 'chassis' => 'Mercedes-Benz']);

        $this->get('/vehicles?'.http_build_query(['search' => $search]))
            ->assertSee('IVS-2622')
            ->assertDontSee('QWE9A87');
    }

    public function test_list_is_filtered_by_type_and_seat_type(): void
    {
        Vehicle::factory()->create(['plate' => 'AAA1111', 'type' => VehicleType::Van, 'seat_type' => SeatType::Standard]);
        Vehicle::factory()->create(['plate' => 'BBB2222', 'type' => VehicleType::Coach, 'seat_type' => SeatType::Standard]);
        Vehicle::factory()->create(['plate' => 'CCC3333', 'type' => VehicleType::Coach, 'seat_type' => SeatType::Sleeper]);

        $this->get('/vehicles?type=coach')->assertDontSee('AAA-1111')->assertSee('BBB-2222')->assertSee('CCC-3333');
        $this->get('/vehicles?type=coach&seat_type=sleeper')->assertDontSee('BBB-2222')->assertSee('CCC-3333');
        $this->get('/vehicles?type=aviao')->assertRedirect('/vehicles');
    }

    public function test_search_is_limited_to_255_letters(): void
    {
        $this->get('/vehicles?search='.str_repeat('a', 255))->assertOk();
        $this->get('/vehicles?search='.str_repeat('a', 256))->assertRedirect('/vehicles');
    }

    public function test_empty_list_shows_a_message(): void
    {
        $this->get('/vehicles')->assertSee('Nenhum veículo encontrado.');
    }
}
