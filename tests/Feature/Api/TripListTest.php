<?php

namespace Tests\Feature\Api;

use App\Enums\TripRule;
use App\Enums\TripStatus;
use App\Enums\VehicleType;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TripListTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN_MESSAGE = 'Token ausente, errado ou vencido. Para conseguir um, use POST /api/login.';

    public function test_trips_are_listed_without_the_personal_data_of_the_driver(): void
    {
        $vehicle = Vehicle::factory()->create(['prefix' => 202, 'plate' => 'IVS2622', 'type' => VehicleType::Coach, 'capacity' => 46]);
        $driver = Driver::factory()->create(['name' => 'João Silva']);
        $trip = Trip::factory()->for($vehicle)->for($driver)->create([
            'name' => 'ChocoFest',
            'status' => TripStatus::InProgress,
            'rule' => TripRule::Tourism,
            'origin' => 'Pelotas',
            'destination' => 'Gramado',
            'departure_at' => '2026-12-28 08:00',
            'arrival_at' => '2026-12-28 14:00',
            'ticket_price' => 40,
        ]);

        $this->withToken($this->token())->get('/api/trips')->assertOk()->assertExactJson(['data' => [[
            'id' => $trip->id,
            'name' => 'ChocoFest',
            'status' => 'in_progress',
            'status_label' => 'Em andamento',
            'rule' => 'tourism',
            'rule_label' => 'Turismo',
            'origin' => 'Pelotas',
            'destination' => 'Gramado',
            'departure_at' => '2026-12-28T08:00:00-03:00',
            'arrival_at' => '2026-12-28T14:00:00-03:00',
            'ticket_price' => '40.00',
            'vehicle' => ['prefix' => 202, 'plate' => 'IVS-2622', 'type' => 'Ônibus Rodoviário', 'capacity' => 46],
            'driver' => ['name' => 'João Silva'],
        ]]]);
    }

    public function test_all_trips_come_in_a_single_list_from_the_newest_to_the_oldest(): void
    {
        Trip::factory()->count(10)->create(['departure_at' => '2026-12-28 08:00', 'arrival_at' => '2026-12-28 14:00']);
        $oldest = Trip::factory()->create(['departure_at' => '2026-01-10 08:00', 'arrival_at' => '2026-01-10 14:00']);
        $newest = Trip::factory()->create(['departure_at' => '2027-05-10 08:00', 'arrival_at' => '2027-05-10 14:00']);

        $this->withToken($this->token())->get('/api/trips')
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('data.0.id', $newest->id)
            ->assertJsonPath('data.11.id', $oldest->id);
    }

    public function test_list_without_trips_is_empty(): void
    {
        $this->withToken($this->token())->get('/api/trips')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_missing_token_gets_an_error_instead_of_the_login_page(): void
    {
        $this->get('/api/trips')->assertUnauthorized()->assertExactJson(['message' => self::TOKEN_MESSAGE]);
    }

    public function test_wrong_token_is_rejected(): void
    {
        $this->withToken('1|errado')->get('/api/trips')->assertUnauthorized()->assertExactJson(['message' => self::TOKEN_MESSAGE]);
    }

    public function test_session_of_the_site_does_not_replace_the_token(): void
    {
        $this->actingAs(User::factory()->create())->get('/api/trips')->assertUnauthorized();
    }

    #[TestWith([['blocked_at' => '2026-12-23 09:00'], 'Este usuário está bloqueado. Fale com um administrador.'])]
    #[TestWith([['must_change_password' => true], 'Entre no site e troque a senha provisória antes de usar a API.'])]
    public function test_token_of_a_user_without_access_is_refused(array $attributes, string $message): void
    {
        $token = $this->token(User::factory()->create($attributes));

        $this->withToken($token)->get('/api/trips')->assertForbidden()->assertExactJson(['message' => $message]);
    }

    #[TestWith(['/api/unknown', 404, 'Este endereço não existe na API.'])]
    #[TestWith(['/api/login', 405, 'Este endereço não aceita o método GET.'])]
    public function test_errors_are_short_json_even_in_debug_mode(string $path, int $status, string $message): void
    {
        config(['app.debug' => true]);

        $this->get($path)->assertStatus($status)->assertExactJson(['message' => $message]);
    }

    private function token(?User $user = null): string
    {
        return ($user ?? User::factory()->create())->createToken('api')->plainTextToken;
    }
}
