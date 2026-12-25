<?php

namespace Tests\Feature\Trips;

use App\Enums\TripStatus;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UpcomingTripsTest extends TestCase
{
    use RefreshDatabase;

    private const RED_DOT = 'rounded-full bg-danger';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-03-30 15:00');

        $this->actingAs(User::factory()->create());
    }

    public function test_bell_lists_the_trips_of_the_next_24_hours(): void
    {
        $this->createTrip('Amanhã cedo', '2027-03-31 07:00');
        $this->createTrip('Hoje à noite', '2027-03-30 20:30');

        $this->get('/vehicles')
            ->assertSee('Viagens nas próximas 24 horas: 2')
            ->assertSee(self::RED_DOT)
            ->assertSeeInOrder(['Hoje à noite', 'Hoje às 20:30', 'Amanhã cedo', 'Amanhã às 07:00']);
    }

    public function test_bell_reminds_about_trips_that_arrived_and_were_not_completed(): void
    {
        $this->createTrip('Chegou agora', '2027-03-30 10:00');
        $this->createTrip('Esquecida', '2027-03-20 08:00');

        $this->get('/vehicles')
            ->assertSee('Viagens nas próximas 24 horas: 0. Para concluir: 2')
            ->assertSee(self::RED_DOT)
            ->assertSeeInOrder(['Nenhuma viagem.', 'Já chegaram e falta concluir', 'Chegou agora', 'Chegou em 30/03', 'Esquecida', 'Chegou em 20/03'])
            ->assertDontSee('Ver todas na lista');
    }

    public function test_bell_does_not_grow_with_every_forgotten_trip(): void
    {
        foreach (range(1, 11) as $day) {
            $this->createTrip("Viagem do dia {$day}.", "2027-03-{$day} 08:00");
        }

        $this->get('/vehicles')
            ->assertSee('Para concluir: 11')
            ->assertSeeInOrder(['Viagem do dia 11.', 'Viagem do dia 2.', '/trips?status=in_progress&amp;until=2027-03-30', 'Ver todas na lista'], false)
            ->assertDontSee('Viagem do dia 1.');
    }

    #[TestWith(['2027-03-30 14:59', TripStatus::InProgress])]
    #[TestWith(['2027-03-30 10:01', TripStatus::InProgress])]
    #[TestWith(['2027-03-31 15:01', TripStatus::InProgress])]
    #[TestWith(['2027-03-30 20:30', TripStatus::Canceled])]
    #[TestWith(['2027-03-30 20:30', TripStatus::Completed])]
    #[TestWith(['2027-03-20 08:00', TripStatus::Canceled])]
    #[TestWith(['2027-03-20 08:00', TripStatus::Completed])]
    public function test_other_trips_do_not_light_the_bell(string $departure, TripStatus $status): void
    {
        $this->createTrip('Fora do sino', $departure, $status);

        $this->get('/vehicles')
            ->assertSee('Viagens nas próximas 24 horas: 0. Para concluir: 0')
            ->assertSee('Nenhuma viagem.')
            ->assertDontSee('Já chegaram e falta concluir')
            ->assertDontSee(self::RED_DOT)
            ->assertDontSee('Fora do sino');
    }

    #[TestWith(['/trips'])]
    #[TestWith(['/vehicles'])]
    #[TestWith(['/drivers'])]
    #[TestWith(['/users'])]
    public function test_bell_appears_on_the_lists(string $url): void
    {
        $this->get($url)->assertSee('Viagens nas próximas 24 horas');
    }

    public function test_trip_page_has_no_bell(): void
    {
        $this->get('/trips/create')->assertDontSee('Viagens nas próximas 24 horas');
    }

    private function createTrip(string $name, string $departure, TripStatus $status = TripStatus::InProgress): void
    {
        Trip::factory()->create([
            'name' => $name,
            'status' => $status,
            'departure_at' => $departure,
            'arrival_at' => Carbon::parse($departure)->addHours(5),
        ]);
    }
}
