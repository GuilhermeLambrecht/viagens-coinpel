<?php

namespace Tests\Feature\Activities;

use App\Enums\ActivityAction;
use App\Enums\ActivityModule;
use App\Enums\Amenity;
use App\Enums\ContractStatus;
use App\Enums\LicenseCategory;
use App\Enums\PackageItem;
use App\Models\Activity;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Driver;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Trip;
use App\Models\TripCost;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class ChangeLogTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00');
        $this->user = User::factory()->create(['name' => 'Pedro Costa']);
        $this->actingAs($this->user);

        Http::fake(['viacep.com.br/*' => Http::response(['localidade' => 'Pelotas', 'uf' => 'RS'])]);
    }

    public function test_it_records_who_did_what_and_when(): void
    {
        $this->post('/clients', $this->client())->assertSessionHasNoErrors();

        $activity = $this->lastActivity();

        $this->assertSame($this->user->id, $activity->user_id);
        $this->assertSame('Pedro Costa', $activity->user_name);
        $this->assertSame(ActivityAction::Created, $activity->action);
        $this->assertSame(ActivityModule::Clients, $activity->module);
        $this->assertSame(Client::sole()->id, $activity->record_id);
        $this->assertSame('Cadastrou o cliente Ana Martins', $activity->description);
        $this->assertNull($activity->details);
        $this->assertSame('127.0.0.1', $activity->ip_address);
        $this->assertSame('2026-12-23 10:00:00', $activity->created_at->toDateTimeString());
    }

    public function test_personal_data_is_named_but_never_saved(): void
    {
        $client = Client::factory()->create($this->client());

        $this->put("/clients/{$client->id}", $this->client([
            'name' => 'Ana Paula Martins', 'birth_date' => '1987-08-02', 'cpf' => '529.982.247-25', 'phone' => '(53) 984492078', 'email' => 'nova@example.com', 'city' => 'Rio Grande', 'state' => 'SC',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('Editou o cliente Ana Paula Martins', $this->lastActivity()->description);
        $this->assertSame("Nome: de Ana Martins para Ana Paula Martins\nDados alterados: Data de nascimento, CPF, Telefone, E-mail, Cidade, Estado", $this->lastActivity()->details);
        $this->assertNothingLeaked('1987-08-02', '02/08/1987', '1991-03-14', '14/03/1991', '52998224725', '529.982', '984492078', 'nova@example.com', 'Rio Grande');
    }

    public function test_trip_shows_the_values_before_and_after(): void
    {
        $trip = Trip::factory()->for(Vehicle::factory()->create(['prefix' => 202, 'capacity' => 46]))->for($this->busDriver('Carlos Vinícius'))->create([
            'name' => 'ChocoFest', 'origin' => 'Pelotas', 'destination' => 'Gramado', 'departure_at' => '2026-12-28 15:00', 'arrival_at' => '2026-12-28 22:00', 'ticket_price' => 40,
        ]);

        $this->put("/trips/{$trip->id}", [
            'name' => 'Natal Luz', 'status' => 'in_progress', 'rule' => 'college', 'origin' => 'Rio Grande', 'destination' => 'Canela',
            'departure_date' => '2026-12-29', 'departure_time' => '08:00', 'arrival_date' => '2026-12-29', 'arrival_time' => '16:30', 'ticket_price' => '1.250,50',
            'vehicle_id' => Vehicle::factory()->create(['prefix' => 203, 'capacity' => 40])->id,
            'driver_id' => $this->busDriver('Amanda Ribeiro')->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Editou a viagem Natal Luz - 29/12/2026', $this->lastActivity()->description);
        $this->assertSame(implode("\n", [
            'Nome: de ChocoFest para Natal Luz',
            'Regra: de Turismo para Faculdade',
            'Origem: de Pelotas para Rio Grande',
            'Destino: de Gramado para Canela',
            'Saída: de 28/12/2026 15:00 para 29/12/2026 08:00',
            'Chegada: de 28/12/2026 22:00 para 29/12/2026 16:30',
            'Passagem avulsa: de R$ 40,00 para R$ 1.250,50',
            'Veículo: de 202 para 203',
            'Motorista: de Carlos Vinícius para Amanda Ribeiro',
        ]), $this->lastActivity()->details);
    }

    public function test_vehicle_shows_lists_and_empty_values(): void
    {
        $vehicle = Vehicle::factory()->create(['prefix' => 202, 'plate' => 'IVS2622', 'capacity' => 40, 'amenities' => []]);

        $this->put("/vehicles/{$vehicle->id}", [...$vehicle->toArray(), 'plate' => 'IVS2C22', 'capacity' => 46, 'amenities' => ['internet', 'toilet']])->assertSessionHasNoErrors();

        $this->assertSame('Editou o veículo 202', $this->lastActivity()->description);
        $this->assertSame("Placa: de IVS-2622 para IVS2C22\nCapacidade: de 40 para 46\nComodidades: de vazio para Internet, WC", $this->lastActivity()->details);
    }

    public function test_changing_only_the_order_of_a_list_is_not_a_change(): void
    {
        $package = Package::factory()->create(['name' => 'Com hotel', 'price' => 390, 'items' => [PackageItem::Guide, PackageItem::Lodging]]);
        $form = ['name' => 'Com hotel', 'trip_id' => $package->trip_id, 'items' => ['lodging', 'guide']];

        $this->put("/packages/{$package->id}", [...$form, 'price' => '390,00'])->assertSessionHasNoErrors();
        $this->assertSame(ActivityAction::Created, $this->lastActivity()->action);

        $this->put("/packages/{$package->id}", [...$form, 'price' => '420,00'])->assertSessionHasNoErrors();
        $this->assertSame('Valor: de R$ 390,00 para R$ 420,00', $this->lastActivity()->details);
    }

    public function test_contract_shows_the_client_the_trip_and_the_new_status(): void
    {
        $contract = Contract::factory()->for(Client::factory()->create(['name' => 'Ana Martins']))->for(Trip::factory()->create(['name' => 'ChocoFest']))->create();

        $this->put("/contracts/{$contract->id}", ['status' => ContractStatus::Canceled->value])->assertSessionHasNoErrors();
        $this->assertSame('Editou o contrato de Ana Martins na viagem ChocoFest', $this->lastActivity()->description);
        $this->assertSame('Situação: de Pendente para Cancelado', $this->lastActivity()->details);
    }

    public function test_payment_received_and_undone_are_recorded(): void
    {
        $contract = Contract::factory()->for(Client::factory()->create(['name' => 'Ana Martins']))->for(Trip::factory()->create(['name' => 'ChocoFest', 'departure_at' => '2026-12-28 15:00']))->create(['price' => 390]);
        $payment = $contract->payments()->sole();
        $name = 'o pagamento de R$ 390,00 de Ana Martins na viagem ChocoFest';
        $last = fn (int $count) => Activity::latest('id')->take($count)->get()->map(fn (Activity $activity) => [$activity->module, $activity->action, $activity->description, $activity->details])->all();

        $this->put("/payments/{$payment->id}", ['due_date' => '2026-12-26'])->assertSessionHas('success');
        $this->assertSame([[ActivityModule::Payments, ActivityAction::Updated, "Editou {$name}", 'Vencimento: de 28/12/2026 para 26/12/2026']], $last(1));

        $this->post("/payments/{$payment->id}/receipt", ['payment_method' => 'pix'])->assertSessionHas('success');
        $this->assertSame([
            [ActivityModule::Contracts, ActivityAction::Updated, 'Editou o contrato de Ana Martins na viagem ChocoFest', 'Situação: de Pendente para Pago'],
            [ActivityModule::Payments, ActivityAction::Received, "Recebeu {$name}", 'Recebido em 23/12/2026, Pix, por Pedro Costa'],
        ], $last(2));

        $this->delete("/payments/{$payment->id}/receipt")->assertSessionHas('success');
        $this->assertSame([
            [ActivityModule::Contracts, ActivityAction::Updated, 'Editou o contrato de Ana Martins na viagem ChocoFest', 'Situação: de Pago para Pendente'],
            [ActivityModule::Payments, ActivityAction::ReceiptUndone, "Marcou como não recebido {$name}", 'Recebido em 23/12/2026, Pix, por Pedro Costa'],
        ], $last(2));
    }

    public function test_what_was_deleted_stays_in_the_log(): void
    {
        $trip = Trip::factory()->for(Vehicle::factory()->state(['prefix' => 202]))->create(['name' => 'ChocoFest', 'departure_at' => '2026-12-28 15:00']);
        $contract = Contract::factory()->for(Client::factory()->create(['name' => 'Ana Martins']))->for($trip)->for($this->user, 'seller')->create(['price' => 1390]);

        $this->delete("/contracts/{$contract->id}")->assertSessionHas('success');

        $this->assertSame([$contract->id, 'Deletou o contrato de Ana Martins na viagem ChocoFest'], [$this->lastActivity()->record_id, $this->lastActivity()->description]);
        $this->assertSame("Cliente: Ana Martins\nViagem: ChocoFest - 28/12/2026 15:00, veículo 202\nCompra: Passagem avulsa\nVendido por: Pedro Costa\nValor: R$ 1.390,00\nDesconto: R$ 0,00\nMulta: R$ 0,00\nSituação: Pendente", $this->lastActivity()->details);
    }

    public function test_other_order_of_the_same_options_is_not_a_change(): void
    {
        $vehicle = Vehicle::factory()->create(['amenities' => [Amenity::cases()[0], Amenity::cases()[1]]]);
        $package = Package::factory()->create(['items' => [PackageItem::cases()[0], PackageItem::cases()[1]]]);
        $activities = Activity::count();

        $vehicle->update(['amenities' => [Amenity::cases()[1], Amenity::cases()[0]]]);
        $package->update(['items' => [PackageItem::cases()[1], PackageItem::cases()[0]]]);

        $this->assertSame($activities, Activity::count());
    }

    public function test_changing_to_a_driver_with_the_same_name_is_recorded(): void
    {
        [$first, $second] = Driver::factory()->count(2)->create(['name' => 'Carlos Silva']);
        $trip = Trip::factory()->for($first)->create();

        $trip->update(['driver_id' => $second->id]);

        $this->assertSame('Motorista: de Carlos Silva para outro com o mesmo nome', $this->lastActivity()->details);
    }

    public function test_moving_a_package_between_trips_with_the_same_name_is_recorded(): void
    {
        [$first, $second] = array_map(fn (int $prefix) => Trip::factory()
            ->for(Vehicle::factory()->state(['prefix' => $prefix]))
            ->create(['name' => 'ChocoFest', 'departure_at' => '2026-12-28 15:00', 'arrival_at' => '2026-12-28 22:00']), [202, 203]);

        $package = Package::factory()->for($first)->create(['name' => 'Com hotel', 'price' => 390, 'items' => [PackageItem::Lodging]]);

        $this->put("/packages/{$package->id}", ['name' => 'Com hotel', 'trip_id' => $second->id, 'price' => '390,00', 'items' => ['lodging']])->assertSessionHasNoErrors();

        $this->assertSame('Viagem: de ChocoFest - 28/12/2026 15:00, veículo 202 para ChocoFest - 28/12/2026 15:00, veículo 203', $this->lastActivity()->details);
    }

    public function test_personal_data_of_a_deleted_record_is_not_saved(): void
    {
        $client = Client::factory()->create($this->client(['city' => 'Rio Grande']));

        $this->delete("/clients/{$client->id}")->assertSessionHas('success');

        $this->assertSame('Nome: Ana Martins', $this->lastActivity()->details);
        $this->assertNothingLeaked('1991-03-14', '14/03/1991', '11122233396', '53999990001', 'ana@example.com', 'Rio Grande');
    }

    public function test_driver_with_a_new_photo_is_recorded_once(): void
    {
        Storage::fake('local');

        $this->post('/drivers', $this->driver(['photo' => UploadedFile::fake()->image('foto.jpg')]))->assertSessionHasNoErrors();

        $driver = Driver::sole();
        $this->assertSame(1, Activity::where('module', 'drivers')->count());
        $this->assertSame('Cadastrou o motorista Amanda Siqueira', $this->lastActivity()->description);

        $this->put("/drivers/{$driver->id}", $this->driver(['phone' => '(53) 999990000', 'license_expiry' => '09/30', 'photo' => UploadedFile::fake()->image('nova.jpg')]))->assertSessionHasNoErrors();
        $this->assertSame(2, Activity::where('module', 'drivers')->count());
        $this->assertSame('Dados alterados: Telefone, Validade da CNH, Foto', $this->lastActivity()->details);

        $this->put("/drivers/{$driver->id}/photo", ['photo' => UploadedFile::fake()->image('outra.jpg')])->assertSessionHasNoErrors();
        $this->assertSame('Dados alterados: Foto', $this->lastActivity()->details);
        $this->assertNothingLeaked('999990000', '04824710006', '12345678901', 'drivers/');
    }

    public function test_user_changes_are_recorded_without_the_password(): void
    {
        $this->post('/users', ['name' => 'Maria Reis', 'email' => 'maria@example.com', 'password' => 'provisoria-1'])->assertSessionHasNoErrors();
        $this->assertSame('Cadastrou o usuário Maria Reis', $this->lastActivity()->description);

        $maria = User::firstWhere('email', 'maria@example.com');

        $this->put("/users/{$maria->id}", ['name' => 'Maria Reis', 'email' => 'maria.reis@example.com', 'password' => 'provisoria-2'])->assertSessionHasNoErrors();
        $this->assertSame('Dados alterados: E-mail, Senha', $this->lastActivity()->details);

        $this->post("/users/{$maria->id}/block");
        $this->assertSame([ActivityAction::Blocked, 'Bloqueou o usuário Maria Reis'], [$this->lastActivity()->action, $this->lastActivity()->description]);

        $this->delete("/users/{$maria->id}/block");
        $this->assertSame([ActivityAction::Unblocked, 'Desbloqueou o usuário Maria Reis'], [$this->lastActivity()->action, $this->lastActivity()->description]);

        $this->delete("/users/{$maria->id}");
        $this->assertSame('Deletou o usuário Maria Reis', $this->lastActivity()->description);

        $this->assertSame(5, Activity::where('record_id', $maria->id)->where('module', 'users')->count());
        $this->assertNothingLeaked('provisoria-', 'maria.reis@', '$2y$');
    }

    public function test_the_log_keeps_the_name_of_a_deleted_user(): void
    {
        $maria = User::factory()->create(['name' => 'Maria Reis']);

        $this->actingAs($maria)->post('/clients', $this->client());
        $this->actingAs($this->user)->delete("/users/{$maria->id}")->assertSessionHas('success');

        $activity = Activity::firstWhere('module', 'clients');

        $this->assertSame([$maria->id, 'Maria Reis'], [$activity->user_id, $activity->user_name]);
    }

    #[TestWith(['clients'])]
    #[TestWith(['contracts'])]
    #[TestWith(['drivers'])]
    #[TestWith(['packages'])]
    #[TestWith(['trips'])]
    #[TestWith(['users'])]
    #[TestWith(['vehicles'])]
    public function test_every_module_records_what_is_created_and_deleted(string $module): void
    {
        $model = ['clients' => Client::class, 'contracts' => Contract::class, 'drivers' => Driver::class, 'packages' => Package::class, 'trips' => Trip::class, 'users' => User::class, 'vehicles' => Vehicle::class][$module];
        $record = $model::factory()->create();

        $this->delete("/{$module}/{$record->id}")->assertSessionHas('success');

        $this->assertModelMissing($record);
        $this->assertSame(['created', 'deleted'], Activity::where('module', $module)->where('record_id', $record->id)->orderBy('id')->toBase()->pluck('action')->all());
    }

    #[TestWith([Client::class])]
    #[TestWith([Contract::class])]
    #[TestWith([Driver::class, ['photo_path']])]
    #[TestWith([Package::class])]
    #[TestWith([Payment::class, [], ['contract_id', 'amount']])]
    #[TestWith([Trip::class])]
    #[TestWith([TripCost::class])]
    #[TestWith([User::class, [], ['must_change_password']])]
    #[TestWith([Vehicle::class])]
    public function test_no_field_is_forgotten_by_the_log(string $model, array $extra = [], array $ignored = []): void
    {
        $record = $model::factory()->create();

        $this->assertEqualsCanonicalizing([...array_diff($record->getFillable(), $ignored), ...$extra], array_keys($record->activityFields()));
    }

    public function test_saving_a_form_without_changes_records_nothing(): void
    {
        $this->seed(DemoSeeder::class);
        $this->assertSame(0, Activity::where('module', '!=', 'users')->count(), 'Os exemplos não entram no log.');

        $before = Activity::count();

        foreach (Driver::all() as $driver) {
            $this->put("/drivers/{$driver->id}", [
                ...$driver->toArray(),
                'birth_date' => $driver->birth_date->format('Y-m-d'),
                'has_license' => $driver->hasLicense() ? '1' : '0',
                'license_expiry' => $driver->license_expires_at?->format('m/y'),
            ])->assertSessionHasNoErrors();
        }

        foreach (Trip::all() as $trip) {
            $this->put("/trips/{$trip->id}", [
                ...$trip->toArray(),
                'departure_date' => $trip->departure_at->format('Y-m-d'), 'departure_time' => $trip->departure_at->format('H:i'),
                'arrival_date' => $trip->arrival_at->format('Y-m-d'), 'arrival_time' => $trip->arrival_at->format('H:i'),
            ])->assertSessionHasNoErrors();
        }

        foreach (['clients' => Client::all(), 'vehicles' => Vehicle::all(), 'packages' => Package::all(), 'contracts' => Contract::all(), 'costs' => TripCost::all()] as $module => $records) {
            foreach ($records as $record) {
                // O formulário de um pacote já vendido não envia a viagem nem os itens.
                $this->put("/{$module}/{$record->id}", $module === 'packages' ? $record->only('name', 'price') : $record->toArray())->assertSessionHasNoErrors();
            }
        }

        $this->put("/users/{$this->user->id}", ['name' => 'Pedro Costa', 'email' => $this->user->email, 'password' => ''])->assertSessionHasNoErrors();

        $this->assertSame($before, Activity::count());
    }

    public function test_refused_changes_are_not_recorded(): void
    {
        $trip = Trip::factory()->create();
        $before = Activity::count();

        $this->post('/clients', $this->client(['cpf' => '111.111.111-11']))->assertSessionHasErrors('cpf');
        $this->delete("/vehicles/{$trip->vehicle_id}")->assertSessionHas('error');
        $this->delete("/users/{$this->user->id}")->assertForbidden();

        $this->assertSame($before, Activity::count());
    }

    public function test_nothing_is_changed_when_the_log_cannot_be_saved(): void
    {
        Storage::fake('local');
        $driver = $this->busDriver('Carlos Vinícius');
        $driver->replacePhoto(UploadedFile::fake()->image('foto.jpg'));
        $client = Client::factory()->create(['name' => 'Ana Martins']);

        Activity::creating(fn () => throw new RuntimeException('Log fora do ar.'));

        $this->post('/clients', $this->client(['cpf' => '529.982.247-25']))->assertServerError();
        $this->put("/clients/{$client->id}", $this->client(['name' => 'Outro nome']))->assertServerError();
        $this->delete("/drivers/{$driver->id}")->assertServerError();

        $this->assertSame(['Ana Martins'], Client::pluck('name')->all());
        $this->assertModelExists($driver);
        Storage::assertExists($driver->photo_path);
    }

    public function test_commands_of_the_server_are_recorded_as_the_system(): void
    {
        auth()->logout();

        $client = Client::factory()->create();

        $this->assertSame([null, 'Sistema', $client->id], [$this->lastActivity()->user_id, $this->lastActivity()->user_name, $this->lastActivity()->record_id]);
    }

    private function lastActivity(): Activity
    {
        return Activity::query()->orderByDesc('id')->first();
    }

    private function assertNothingLeaked(string ...$secrets): void
    {
        $log = Activity::all()->toJson(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        foreach ($secrets as $secret) {
            $this->assertStringNotContainsString($secret, $log);
        }
    }

    private function busDriver(string $name): Driver
    {
        return Driver::factory()->create(['name' => $name, 'license_number' => fake()->unique()->numerify('###########'), 'license_category' => LicenseCategory::D, 'license_expires_at' => '2030-12-31']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function client(array $data = []): array
    {
        return ['name' => 'Ana Martins', 'birth_date' => '1991-03-14', 'cpf' => '11122233396', 'phone' => '53999990001', 'email' => 'ana@example.com', 'city' => 'Pelotas', 'state' => 'RS', ...$data];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function driver(array $data = []): array
    {
        return [
            'name' => 'Amanda Siqueira', 'birth_date' => '1990-10-06', 'registration_number' => '12548795', 'cpf' => '048.247.100-06', 'rg' => '1234567890',
            'zip_code' => '96015-190', 'street' => 'Rua Major', 'street_number' => '100', 'city' => 'Pelotas', 'state' => 'RS',
            'email' => 'amanda@example.com', 'phone' => '(53) 984492078',
            'has_license' => '1', 'license_category' => 'D', 'license_number' => '12345678901', 'license_expiry' => '08/30',
            ...$data,
        ];
    }
}
