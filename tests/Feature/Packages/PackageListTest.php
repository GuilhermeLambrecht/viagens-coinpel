<?php

namespace Tests\Feature\Packages;

use App\Enums\PackageItem;
use App\Enums\TripStatus;
use App\Models\Package;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PackageListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->actingAs(User::factory()->create());
    }

    public function test_list_shows_the_package_and_the_actions(): void
    {
        Package::factory()
            ->for(Trip::factory()->state(['name' => 'ChocoFest', 'departure_at' => '2026-12-28 08:00', 'arrival_at' => '2026-12-28 14:00']))
            ->create(['name' => 'ChocoFest com hotel', 'price' => 1390, 'items' => [PackageItem::Lodging, PackageItem::Tickets]]);

        $this->get('/packages')->assertOk()->assertSeeInOrder([
            'Adicionar pacote', 'Pesquisar pacote',
            'Pacote', 'Viagem', 'Saída', 'Inclui', 'Valor',
            'ChocoFest com hotel', 'ChocoFest', '28/12/2026', 'Hospedagem, Ingressos', 'R$ 1.390,00', 'Editar pacote', 'Deletar pacote',
        ]);
    }

    public function test_packages_follow_the_order_of_the_trips(): void
    {
        $january = Trip::factory()->create(['departure_at' => '2027-01-10 08:00', 'arrival_at' => '2027-01-10 14:00']);
        $december = Trip::factory()->create(['departure_at' => '2026-12-28 08:00', 'arrival_at' => '2026-12-28 14:00']);
        $november = Trip::factory()->create(['departure_at' => '2026-11-10 08:00', 'arrival_at' => '2026-11-10 14:00']);

        Package::factory()->for($november)->create(['name' => 'Aurora']);
        Package::factory()->for($january)->create(['name' => 'Praia com hotel']);
        Package::factory()->for($january)->create(['name' => 'Praia básico']);
        Package::factory()->for($december)->create(['name' => 'Serra']);

        $this->get('/packages')->assertSeeInOrder(['Serra', 'Praia básico', 'Praia com hotel', 'Aurora']);
    }

    #[TestWith(['praia'])]
    #[TestWith(['verao'])]
    #[TestWith(['camboriu'])]
    public function test_search_finds_by_package_trip_or_destination(string $search): void
    {
        Package::factory()
            ->for(Trip::factory()->state(['name' => 'Férias de Verão', 'destination' => 'Balneário Camboriú']))
            ->create(['name' => 'Praia completa']);
        Package::factory()
            ->for(Trip::factory()->state(['name' => 'ChocoFest', 'destination' => 'Gramado']))
            ->create(['name' => 'Chocolate com ingresso']);

        $this->get("/packages?search={$search}")
            ->assertSee('Praia completa')
            ->assertDontSee('Chocolate com ingresso');
    }

    public function test_list_is_filtered_by_item_and_trip_status(): void
    {
        $canceled = Trip::factory()->create(['status' => TripStatus::Canceled]);

        Package::factory()->create(['name' => 'Com hotel', 'items' => [PackageItem::Lodging, PackageItem::Guide]]);
        Package::factory()->create(['name' => 'Com ingresso', 'items' => [PackageItem::Tickets]]);
        Package::factory()->for($canceled)->create(['name' => 'Hotel cancelado', 'items' => [PackageItem::Lodging]]);

        $this->get('/packages?item=lodging')->assertSee('Com hotel')->assertSee('Hotel cancelado')->assertDontSee('Com ingresso');
        $this->get('/packages?item=lodging&status=canceled')->assertSee('Hotel cancelado')->assertDontSee('Com hotel');
        $this->get('/packages?item=piscina')->assertRedirect('/packages');
    }

    public function test_package_of_a_canceled_trip_has_a_tag(): void
    {
        $trip = Trip::factory()->create(['name' => 'Fenadoce']);
        Package::factory()->for($trip)->create();

        // "Cancelada" também é uma opção do filtro, então o teste procura só na linha do pacote.
        $row = '#Fenadoce\s+<span[^>]*>Cancelada</span>#';

        $this->assertDoesNotMatchRegularExpression($row, $this->get('/packages')->getContent());

        $trip->update(['status' => TripStatus::Canceled]);

        $this->assertMatchesRegularExpression($row, $this->get('/packages')->getContent());
    }

    public function test_empty_list_shows_a_message(): void
    {
        $this->get('/packages')->assertSee('Nenhum pacote encontrado.');
    }
}
