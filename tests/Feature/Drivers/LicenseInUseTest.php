<?php

namespace Tests\Feature\Drivers;

use App\Enums\LicenseCategory;
use App\Enums\TripStatus;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * O motorista com viagem marcada não pode perder a CNH que ela exige.
 */
class LicenseInUseTest extends TestCase
{
    use RefreshDatabase;

    private const LICENSE_IS_NEEDED = 'Este motorista está na viagem ChocoFest, em 30/03/2027, e precisa desta CNH.';

    private Driver $driver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->driver = Driver::factory()->create(['license_category' => LicenseCategory::D, 'license_expires_at' => '2030-08-31']);

        $this->actingAs(User::factory()->create());
    }

    #[TestWith(['has_license', '0'], 'tirar a CNH')]
    #[TestWith(['license_category', 'B'], 'rebaixar a categoria')]
    #[TestWith(['license_expiry', '02/27'], 'encurtar a validade')]
    public function test_license_needed_by_a_scheduled_trip_is_kept(string $field, string $value): void
    {
        $this->chocoFest();

        $this->update([$field => $value])->assertSessionHasErrors([$field => self::LICENSE_IS_NEEDED]);

        $this->driver->refresh();
        $this->assertSame(LicenseCategory::D, $this->driver->license_category);
        $this->assertSame('2030-08-31', $this->driver->license_expires_at->toDateString());
    }

    public function test_message_appears_on_the_page(): void
    {
        $this->chocoFest();

        $this->from("/drivers/{$this->driver->id}/edit")->followingRedirects()
            ->put("/drivers/{$this->driver->id}", $this->formData(['has_license' => '0']))
            ->assertSee(self::LICENSE_IS_NEEDED);
    }

    public function test_category_and_expiry_problems_appear_together(): void
    {
        $this->chocoFest();

        $this->update(['license_category' => 'B', 'license_expiry' => '02/27'])->assertSessionHasErrors(['license_category', 'license_expiry']);
    }

    #[TestWith(['license_category', 'E'])]
    #[TestWith(['license_category', 'AD'])]
    #[TestWith(['license_expiry', '03/27'], 'vale até o dia da chegada')]
    #[TestWith(['license_expiry', '08/35'], 'renovação')]
    #[TestWith(['license_number', '98765432100'])]
    public function test_changes_that_still_serve_the_trip_are_accepted(string $field, string $value): void
    {
        $this->chocoFest();

        $this->update([$field => $value])->assertSessionHasNoErrors();
    }

    public function test_small_vehicle_only_needs_a_car_license(): void
    {
        $this->chocoFest(['vehicle_id' => Vehicle::factory()->create(['capacity' => 8])]);

        $this->update(['license_category' => 'A'])->assertSessionHasErrors(['license_category' => self::LICENSE_IS_NEEDED]);
        $this->update(['license_category' => 'B'])->assertSessionHasNoErrors();
    }

    #[TestWith([['status' => TripStatus::Canceled]], 'cancelada')]
    #[TestWith([['departure_at' => '2026-12-22 08:00', 'arrival_at' => '2026-12-23 09:59']], 'já chegou')]
    public function test_canceled_or_finished_trip_does_not_hold_the_license(array $trip): void
    {
        $this->chocoFest($trip);

        $this->update(['has_license' => '0'])->assertSessionHasNoErrors();

        $this->assertFalse($this->driver->refresh()->hasLicense());
    }

    #[TestWith([TripStatus::InProgress])]
    #[TestWith([TripStatus::Completed])]
    public function test_driver_on_the_road_keeps_the_license(TripStatus $status): void
    {
        $this->chocoFest(['status' => $status, 'departure_at' => '2026-12-23 08:00', 'arrival_at' => '2026-12-23 14:00']);

        $this->update(['has_license' => '0'])->assertSessionHasErrors('has_license');
    }

    public function test_message_names_the_first_trip_that_needs_the_license(): void
    {
        $this->chocoFest(['name' => 'Beto Carrero', 'departure_at' => '2027-05-10 08:00', 'arrival_at' => '2027-05-10 14:00']);
        $this->chocoFest(['name' => 'City tour', 'departure_at' => '2027-01-10 08:00', 'arrival_at' => '2027-01-10 14:00', 'vehicle_id' => Vehicle::factory()->create(['capacity' => 8])]);
        $this->chocoFest();

        $this->update(['license_category' => 'B'])->assertSessionHasErrors(['license_category' => self::LICENSE_IS_NEEDED]);
    }

    public function test_old_problem_does_not_block_other_changes(): void
    {
        $this->chocoFest();

        // Salvos antes de existir a regra: a categoria não serve para o ônibus e a CNH vence antes da viagem.
        $this->driver->update(['license_category' => LicenseCategory::B, 'license_expires_at' => '2027-01-31']);

        $this->update(['phone' => '(53) 984490000'])->assertSessionHasNoErrors();
        $this->assertSame('53984490000', $this->driver->refresh()->phone);

        $this->update(['has_license' => '0'])->assertSessionHasErrors('has_license');
        $this->update(['license_expiry' => '08/30'])->assertSessionHasNoErrors();
        $this->update(['license_category' => 'D'])->assertSessionHasNoErrors();
        $this->update(['license_category' => 'B'])->assertSessionHasErrors('license_category');
    }

    public function test_driver_without_a_license_and_with_a_trip_can_be_edited_and_receive_one(): void
    {
        $this->chocoFest();
        $this->driver->update(['license_number' => null, 'license_category' => null, 'license_expires_at' => null]);

        $this->update(['has_license' => '0', 'city' => 'Rio Grande'])->assertSessionHasNoErrors();
        $this->update(['has_license' => '1', 'license_category' => 'B', 'license_number' => '12345678900', 'license_expiry' => '08/30'])->assertSessionHasNoErrors();
    }

    public function test_invalid_license_shows_only_its_own_error(): void
    {
        $this->chocoFest();

        $this->update(['license_number' => ''])->assertSessionHasErrors('license_number')->assertSessionDoesntHaveErrors('has_license');
        $this->update(['license_category' => ['B']])->assertSessionHasErrors('license_category');
        $this->update(['license_expiry' => '11/26'])->assertSessionHasErrors(['license_expiry' => 'Esta CNH está vencida.']);
    }

    /**
     * Viagem de 30/03/2027 a 31/03/2027, em um ônibus, com o motorista do teste.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function chocoFest(array $overrides = []): Trip
    {
        return Trip::factory()->create([
            'name' => 'ChocoFest',
            'departure_at' => '2027-03-30 22:00',
            'arrival_at' => '2027-03-31 06:00',
            'vehicle_id' => Vehicle::factory()->create(['capacity' => 46]),
            'driver_id' => $this->driver->id,
            ...$overrides,
        ]);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function update(array $changes)
    {
        session()->forget('errors');

        return $this->put("/drivers/{$this->driver->id}", $this->formData($changes));
    }

    /**
     * Os dados do motorista como estão salvos, com o que muda em cada teste.
     *
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function formData(array $changes): array
    {
        $driver = $this->driver->refresh();

        return [
            ...$driver->only('name', 'registration_number', 'cpf', 'rg', 'zip_code', 'street', 'street_number', 'city', 'email', 'phone', 'license_number'),
            'birth_date' => $driver->birth_date->toDateString(),
            'state' => $driver->state->value,
            'has_license' => $driver->hasLicense() ? '1' : '0',
            'license_category' => $driver->license_category?->value,
            'license_expiry' => $driver->license_expires_at?->format('m/y'),
            ...$changes,
        ];
    }
}
