<?php

namespace Tests\Feature\Trips;

use App\Enums\TripRule;
use App\Enums\TripStatus;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Duplicar uma viagem e criar a volta dela abrem o cadastro preenchido. Quem salva é o formulário, com todas as regras de sempre.
 */
class CopyTripTest extends TestCase
{
    use RefreshDatabase;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->actingAs(User::factory()->create());

        $this->trip = Trip::factory()->create([
            'name' => 'ChocoFest',
            'status' => TripStatus::Canceled,
            'rule' => TripRule::College,
            'origin' => 'Pelotas',
            'destination' => 'Gramado',
            'departure_at' => '2026-12-28 20:00',
            'arrival_at' => '2026-12-30 02:30',
            'ticket_price' => 40,
        ]);
    }

    #[TestWith(['duplicate', 'Pelotas', 'Gramado'])]
    #[TestWith(['return', 'Gramado', 'Pelotas'])]
    public function test_new_trip_opens_with_the_data_of_the_other_one(string $action, string $origin, string $destination): void
    {
        $page = $this->open($action);

        $this->assertField($page, 'name', 'ChocoFest');
        $this->assertField($page, 'origin', $origin);
        $this->assertField($page, 'destination', $destination);
        $this->assertField($page, 'ticket_price', 'R$ 40,00');
        $this->assertStringContainsString('<option value="college" selected>', $page);
        $this->assertStringContainsString('<option value="'.$this->trip->vehicle_id.'" selected>', $page);
        $this->assertStringContainsString('<option value="'.$this->trip->driver_id.'" selected>', $page);

        // A cópia de uma viagem cancelada é uma viagem nova.
        $this->assertStringContainsString('<option value="in_progress" class="bg-white text-ink" selected>', $page);
        $this->assertStringContainsString('Finalizar cadastro', $page);
        $this->assertStringContainsString('action="'.route('trips.store').'"', $page);
        $this->assertDatabaseCount('trips', 1);
    }

    #[TestWith(['duplicate', '20:00', '02:30', 2])]
    #[TestWith(['return', '', '', 0])]
    public function test_dates_are_left_to_be_chosen(string $action, string $departureTime, string $arrivalTime, int $days): void
    {
        $page = $this->open($action);

        $this->assertField($page, 'departure_date', '');
        $this->assertField($page, 'arrival_date', '');
        $this->assertField($page, 'departure_time', $departureTime);
        $this->assertField($page, 'arrival_time', $arrivalTime);
        $this->assertStringContainsString("days: {$days},", $page);
        $this->assertMatchesRegularExpression('/<input[^>]+name="departure_date"[^>]+autofocus/', $page);
    }

    public function test_actions_are_in_the_menu_of_the_list(): void
    {
        $this->get('/trips?status=canceled')
            ->assertSeeInOrder(['Editar viagem', 'Duplicar viagem', 'Criar volta', 'Deletar viagem'])
            ->assertSee("/trips/{$this->trip->id}/duplicate?status=canceled", false)
            ->assertSee("/trips/{$this->trip->id}/return?status=canceled", false);

        $this->get("/trips/{$this->trip->id}/duplicate?status=canceled")->assertSee('href="'.route('trips.index', ['status' => 'canceled']).'"', false);
    }

    public function test_what_was_typed_wins_after_an_error(): void
    {
        $page = $this->from("/trips/{$this->trip->id}/duplicate")->followingRedirects()
            ->post('/trips', ['name' => 'Natal Luz', 'departure_date' => '2027-01-05', 'departure_time' => '07:15', 'origin' => ''])
            ->assertOk()->getContent();

        $this->assertField($page, 'name', 'Natal Luz');
        $this->assertField($page, 'departure_date', '2027-01-05');
        $this->assertField($page, 'departure_time', '07:15');
        $this->assertField($page, 'origin', '');
    }

    #[TestWith(['duplicate'])]
    #[TestWith(['return'])]
    public function test_trip_that_does_not_exist_is_not_found(string $action): void
    {
        $this->get("/trips/999999/{$action}")->assertNotFound();
    }

    private function open(string $action): string
    {
        return $this->get("/trips/{$this->trip->id}/{$action}")->assertOk()->getContent();
    }

    private function assertField(string $page, string $name, string $value): void
    {
        $this->assertMatchesRegularExpression('/<input[^>]+name="'.$name.'"[^>]+value="'.preg_quote($value, '/').'"/', $page);
    }
}
