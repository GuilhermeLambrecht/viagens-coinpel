<?php

namespace Tests\Feature\Packages;

use App\Enums\PackageItem;
use App\Enums\TripStatus;
use App\Models\Contract;
use App\Models\Package;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PackageFormTest extends TestCase
{
    use RefreshDatabase;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->actingAs(User::factory()->create());

        $this->trip = $this->tripLeavingAt('2026-12-28 08:00', ['name' => 'ChocoFest']);
    }

    public function test_package_is_created(): void
    {
        $this->post('/packages', $this->validData())
            ->assertRedirect('/packages')
            ->assertSessionHas('success', 'Pacote cadastrado.');

        $package = Package::sole();

        $this->assertSame('ChocoFest com hotel', $package->name);
        $this->assertTrue($package->trip->is($this->trip));
        $this->assertSame('1390.50', $package->price);
        $this->assertSame([PackageItem::Lodging, PackageItem::Breakfast], $package->items->all());
    }

    public function test_a_trip_can_have_more_than_one_package(): void
    {
        $this->post('/packages', $this->validData());
        $this->post('/packages', $this->validData(['name' => 'ChocoFest com ingresso', 'items' => ['tickets']]))->assertSessionHasNoErrors();

        $this->assertSame(2, $this->trip->packages()->count());
    }

    public function test_all_fields_are_required(): void
    {
        $this->post('/packages')->assertSessionHasErrors(['name', 'trip_id', 'price', 'items' => 'Escolha pelo menos um item.']);
    }

    #[TestWith(['price', 'quarenta', 'Informe um valor como R$ 40,00.'])]
    #[TestWith(['price', 'R$ 100.000,00', 'O valor deve ficar entre R$ 0,00 e R$ 99.999,99.'])]
    #[TestWith(['trip_id', '999999', 'Escolha uma viagem em andamento que ainda não saiu.'])]
    public function test_invalid_values_are_rejected(string $field, string $value, string $message): void
    {
        $this->post('/packages', $this->validData([$field => $value]))->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseEmpty('packages');
    }

    #[TestWith([['piscina'], 'items.0'])]
    #[TestWith([['lodging', 'lodging'], 'items.1'])]
    public function test_unknown_or_repeated_items_are_rejected(array $items, string $error): void
    {
        $this->post('/packages', $this->validData(['items' => $items]))->assertSessionHasErrors($error);
    }

    #[TestWith(['2026-12-28 08:00', TripStatus::Canceled])]
    #[TestWith(['2026-12-28 08:00', TripStatus::Completed])]
    #[TestWith(['2026-12-23 09:59', TripStatus::InProgress])]
    public function test_a_new_package_needs_a_trip_that_will_still_happen(string $departure, TripStatus $status): void
    {
        $trip = $this->tripLeavingAt($departure, ['name' => 'Fenadoce', 'status' => $status]);

        $this->get('/packages/create')->assertDontSee('Fenadoce');
        $this->post('/packages', $this->validData(['trip_id' => $trip->id]))
            ->assertSessionHasErrors(['trip_id' => 'Escolha uma viagem em andamento que ainda não saiu.']);
    }

    public function test_form_lists_the_next_trips_first(): void
    {
        $this->tripLeavingAt('2027-01-10 08:00', ['name' => 'Beto Carrero']);
        $this->tripLeavingAt('2026-12-24 08:00', ['name' => 'Natal Luz']);

        $this->get('/packages/create')->assertSeeInOrder(['Selecione', 'Natal Luz - 24/12/2026', 'ChocoFest - 28/12/2026', 'Beto Carrero - 10/01/2027']);
    }

    public function test_form_explains_when_there_is_no_trip_to_choose(): void
    {
        $this->trip->update(['status' => TripStatus::Canceled]);

        $this->get('/packages/create')->assertSee('Nenhuma viagem disponível');
    }

    public function test_drawer_opens_with_the_package_data(): void
    {
        $package = Package::factory()->for($this->trip)->create(['price' => 1390.5, 'items' => [PackageItem::Guide]]);

        $response = $this->get("/packages/{$package->id}/edit")->assertOk()
            ->assertSee('value="R$ 1.390,50"', false)
            ->assertSee('Salvar alterações');

        $this->assertMatchesRegularExpression('/value="'.$this->trip->id.'"\s+selected/', $response->getContent());
        $this->assertSame(['guide'], $this->checkedItems($response->getContent()));
    }

    public function test_package_is_updated_and_returns_to_the_same_list(): void
    {
        $package = Package::factory()->for($this->trip)->create();

        $this->put("/packages/{$package->id}?item=lodging&page=2", $this->validData(['price' => 'R$ 95,00', 'items' => ['tickets']]))
            ->assertRedirect('/packages?item=lodging&page=2')
            ->assertSessionHas('success', 'Pacote atualizado.');

        $package->refresh();

        $this->assertSame('95.00', $package->price);
        $this->assertSame([PackageItem::Tickets], $package->items->all());
    }

    public function test_package_of_a_canceled_trip_can_be_corrected_but_not_moved_to_another_one(): void
    {
        $package = Package::factory()->for($this->trip)->create();
        $this->trip->update(['status' => TripStatus::Canceled]);
        $other = $this->tripLeavingAt('2026-12-30 08:00', ['status' => TripStatus::Canceled]);

        $this->get("/packages/{$package->id}/edit")->assertSee("ChocoFest - 28/12/2026 08:00, veículo {$this->trip->vehicle->prefix} (cancelada)");
        $this->put("/packages/{$package->id}", $this->validData(['name' => 'Nome certo']))->assertSessionHasNoErrors();
        $this->put("/packages/{$package->id}", $this->validData(['trip_id' => $other->id]))->assertSessionHasErrors('trip_id');

        $this->assertSame('Nome certo', $package->refresh()->name);
        $this->assertTrue($package->trip->is($this->trip));
    }

    public function test_sold_package_keeps_its_trip_and_items(): void
    {
        $package = Package::factory()->for($this->trip)->has(Contract::factory()->for($this->trip))->create(['items' => [PackageItem::Guide]]);
        $other = $this->tripLeavingAt('2026-12-30 08:00');

        $this->get("/packages/{$package->id}/edit")->assertSee('Este pacote já tem contratos, então só o nome e o valor podem mudar.');
        $this->put("/packages/{$package->id}", Arr::except($this->validData(), ['trip_id', 'items']))->assertSessionHasNoErrors();

        // Uma página aberta antes da venda ainda envia a viagem e os itens. Salvar só o resto pareceria que tudo foi salvo.
        $this->from("/packages/{$package->id}/edit")->followingRedirects()
            ->put("/packages/{$package->id}", $this->validData(['name' => 'Outro nome', 'trip_id' => $other->id]))
            ->assertSee('O pacote acabou de ser vendido, então a viagem e os itens não mudam mais.')
            ->assertSee('value="Outro nome"', false)
            ->assertSeeHtml("<option value=\"{$this->trip->id}\" selected")
            ->assertDontSeeHtml("<option value=\"{$other->id}\" selected");

        $package->refresh();

        $this->assertSame('ChocoFest com hotel', $package->name);
        $this->assertSame('1390.50', $package->price);
        $this->assertTrue($package->trip->is($this->trip));
        $this->assertSame([PackageItem::Guide], $package->items->all());
    }

    public function test_items_of_a_sold_package_stay_checked_after_an_error(): void
    {
        $package = Package::factory()->for($this->trip)->has(Contract::factory()->for($this->trip))->create(['items' => [PackageItem::Guide]]);

        $response = $this->from("/packages/{$package->id}/edit")->followingRedirects()
            ->put("/packages/{$package->id}", ['name' => '', 'price' => 'R$ 95,00']);

        $this->assertSame(['guide'], $this->checkedItems($response->getContent()));
    }

    public function test_what_was_filled_in_comes_back_after_an_error(): void
    {
        $response = $this->from('/packages/create')->followingRedirects()
            ->post('/packages', $this->validData(['name' => '']))
            ->assertSee('value="R$ 1.390,50"', false);

        $this->assertSame(['lodging', 'breakfast'], $this->checkedItems($response->getContent()));
    }

    public function test_unchecked_items_do_not_come_back_after_an_error(): void
    {
        $package = Package::factory()->for($this->trip)->create(['items' => [PackageItem::Guide]]);
        $data = $this->validData();
        unset($data['items']);

        $response = $this->from("/packages/{$package->id}/edit")->followingRedirects()
            ->put("/packages/{$package->id}", $data)
            ->assertSee('Escolha pelo menos um item.')
            ->assertSee('aria-invalid="true" aria-describedby="items-error"', false);

        $this->assertSame([], $this->checkedItems($response->getContent()));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function tripLeavingAt(string $departure, array $attributes = []): Trip
    {
        return Trip::factory()->create(['departure_at' => $departure, 'arrival_at' => now()->parse($departure)->addHours(6), ...$attributes]);
    }

    /**
     * @return list<string>
     */
    private function checkedItems(string $html): array
    {
        preg_match_all('/<input[^>]*name="items\[\]"[^>]*>/', $html, $inputs);
        $checked = array_filter($inputs[0], fn ($input) => preg_match('/\schecked[\s>=]/', $input));

        return array_values(array_map(fn ($input) => preg_replace('/.*value="([^"]*)".*/s', '$1', $input), $checked));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'name' => 'ChocoFest com hotel',
            'trip_id' => $this->trip->id,
            'price' => 'R$ 1.390,50',
            'items' => ['lodging', 'breakfast'],
            ...$overrides,
        ];
    }
}
