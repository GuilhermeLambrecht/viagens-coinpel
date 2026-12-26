<?php

namespace Tests\Feature\Trips;

use App\Enums\ActivityAction;
use App\Enums\ActivityModule;
use App\Enums\CostType;
use App\Enums\TripStatus;
use App\Models\Activity;
use App\Models\Trip;
use App\Models\TripCost;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TripCostTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-26 10:00');
        $this->actingAs($this->user = User::factory()->create(['name' => 'Maria Reis']));

        $this->trip = Trip::factory()
            ->for(Vehicle::factory()->create(['prefix' => 202]))
            ->create(['name' => 'ChocoFest', 'origin' => 'Pelotas', 'destination' => 'Gramado', 'departure_at' => '2026-12-28 15:00', 'arrival_at' => '2026-12-29 02:00']);
    }

    public function test_menu_of_the_trip_opens_the_costs_and_comes_back_to_the_same_list(): void
    {
        $page = "/trips/{$this->trip->id}/costs?search=choco&page=1";

        $this->get('/trips?search=choco&page=1')->assertSeeInOrder(['Ver passageiros', $page, 'Custos e lucro', 'Vender passagem']);

        $this->get($page)->assertOk()
            ->assertSeeInOrder(['Custos e lucro:', 'ChocoFest', 'Pelotas para Gramado, saída em 28/12/2026 às 15:00, veículo 202', 'Nenhum custo nesta viagem.'])
            ->assertSee(route('trips.index', ['search' => 'choco', 'page' => 1]))
            ->assertSee("/trips/{$this->trip->id}/costs/create?search=choco&page=1")
            ->assertDontSee('role="dialog"', false);
    }

    public function test_cost_is_saved_with_who_registered_it(): void
    {
        $this->post("/trips/{$this->trip->id}/costs?search=choco", ['type' => 'fuel', 'description' => '', 'amount' => 'R$ 1.250,50'])
            ->assertRedirect("/trips/{$this->trip->id}/costs?search=choco")
            ->assertSessionHas('success', 'Custo cadastrado.');

        $cost = TripCost::sole();

        $this->assertTrue($cost->trip->is($this->trip));
        $this->assertTrue($cost->creator->is($this->user));
        $this->assertSame([CostType::Fuel, null, '1250.50'], [$cost->type, $cost->description, $cost->amount]);
    }

    public function test_nobody_registers_a_cost_for_someone_else_or_for_another_trip(): void
    {
        $other = Trip::factory()->create();

        $this->post("/trips/{$this->trip->id}/costs", ['type' => 'toll', 'amount' => '40', 'creator_id' => User::factory()->create()->id, 'trip_id' => $other->id])->assertSessionHasNoErrors();

        $cost = TripCost::sole();
        $this->assertSame([$this->trip->id, $this->user->id], [$cost->trip_id, $cost->creator_id]);

        // Editar também não muda de quem é nem de qual viagem.
        $this->actingAs(User::factory()->create())->put("/costs/{$cost->id}", ['type' => 'toll', 'amount' => '50', 'trip_id' => $other->id])->assertSessionHasNoErrors();

        $cost->refresh();
        $this->assertSame([$this->trip->id, $this->user->id, '50.00'], [$cost->trip_id, $cost->creator_id, $cost->amount]);
    }

    public function test_newest_cost_comes_first_and_other_trips_stay_out(): void
    {
        TripCost::factory()->for($this->trip)->for($this->user, 'creator')->create(['type' => CostType::Lodging, 'description' => 'Reserva do hotel', 'amount' => 1800]);
        $this->travel(1)->days();
        TripCost::factory()->for($this->trip)->create(['type' => CostType::Toll, 'amount' => 48.4]);
        TripCost::factory()->create(['type' => CostType::Other, 'description' => 'Custo de outra viagem']);

        $this->get("/trips/{$this->trip->id}/costs")->assertOk()
            ->assertSeeInOrder(['27/12/2026', 'Pedágio', 'R$ 48,40', '26/12/2026', 'Hospedagem', 'Reserva do hotel', 'Maria Reis', 'R$ 1.800,00', 'Deletar custo'])
            ->assertDontSee('Custo de outra viagem')
            ->assertDontSee('Nenhum custo nesta viagem.');
    }

    /**
     * @param  array<string, string>  $data
     */
    #[TestWith([['type' => ''], 'type', 'O campo tipo é obrigatório.'])]
    #[TestWith([['type' => 'rent'], 'type', 'Escolha uma opção válida no campo tipo.'])]
    #[TestWith([['amount' => ''], 'amount', 'O campo valor é obrigatório.'])]
    #[TestWith([['amount' => 'R$ 0,00'], 'amount', 'Informe um valor maior que zero.'])]
    #[TestWith([['amount' => '-10'], 'amount', 'O valor deve ficar entre R$ 0,00 e R$ 99.999,99.'])]
    #[TestWith([['amount' => 'R$ 100.000,00'], 'amount', 'O valor deve ficar entre R$ 0,00 e R$ 99.999,99.'])]
    #[TestWith([['amount' => 'mil'], 'amount', 'Informe um valor como R$ 40,00.'])]
    #[TestWith([['type' => 'other'], 'description', 'Em "Outros", diga o que foi pago.'])]
    #[TestWith([['type' => 'other', 'description' => '   '], 'description', 'Em "Outros", diga o que foi pago.'])]
    public function test_invalid_cost_is_refused(array $data, string $field, string $message): void
    {
        $data = [...['type' => 'fuel', 'description' => '', 'amount' => 'R$ 100,00'], ...$data];
        $cost = TripCost::factory()->for($this->trip)->create(['amount' => 70]);

        $this->post("/trips/{$this->trip->id}/costs", $data)->assertSessionHasErrors([$field => $message]);
        $this->put("/costs/{$cost->id}", $data)->assertSessionHasErrors([$field => $message]);

        $this->assertSame('70.00', TripCost::sole()->amount);
    }

    public function test_description_has_the_size_of_its_field(): void
    {
        $send = fn (int $length) => $this->post("/trips/{$this->trip->id}/costs", ['type' => 'fuel', 'amount' => '10', 'description' => str_repeat('é', $length)]);

        $send(256)->assertSessionHasErrors('description');
        $send(255)->assertSessionHasNoErrors();
    }

    public function test_list_in_the_place_of_a_text_is_refused_and_the_drawer_opens_again(): void
    {
        $cost = TripCost::factory()->for($this->trip)->create();

        foreach (["/trips/{$this->trip->id}/costs/create" => ['post', "/trips/{$this->trip->id}/costs"], "/costs/{$cost->id}/edit" => ['put', "/costs/{$cost->id}"]] as $page => [$method, $path]) {
            $this->from($page)->{$method}($path, array_fill_keys(['type', 'description', 'amount'], ['a' => ['b']]))->assertRedirect($page)->assertSessionHasErrors(['type', 'description', 'amount']);
            $this->get($page)->assertOk();
        }
    }

    public function test_only_the_smallest_and_the_largest_values_are_accepted(): void
    {
        foreach (['0,01' => '0.01', 'R$ 99.999,99' => '99999.99'] as $typed => $saved) {
            $this->post("/trips/{$this->trip->id}/costs", ['type' => 'fuel', 'amount' => $typed])->assertSessionHasNoErrors();
            $this->assertSame($saved, TripCost::latest('id')->first()->amount);
        }
    }

    public function test_drawer_to_register_a_cost(): void
    {
        $this->get("/trips/{$this->trip->id}/costs/create?search=choco")->assertOk()
            ->assertSeeInOrder(['Combustível', 'Pedágio', 'Hospedagem', 'Motorista', 'Outros'])
            ->assertSee('<form method="POST" action="'.url("/trips/{$this->trip->id}/costs").'?search=choco"', false)
            ->assertSee('<a href="'.url("/trips/{$this->trip->id}/costs").'?search=choco" aria-label="Fechar" data-discard>', false)
            ->assertSee('placeholder="Opcional, menos em Outros"', false)
            ->assertSee('Finalizar cadastro')
            ->assertDontSee('aria-label="Deletar custo"', false);
    }

    public function test_typed_data_stays_in_the_drawer_after_an_error(): void
    {
        $page = "/trips/{$this->trip->id}/costs/create";

        $this->from($page)->post("/trips/{$this->trip->id}/costs", ['type' => 'other', 'amount' => 'R$ 80,00'])->assertRedirect($page);

        $this->get($page)
            ->assertSee('<option value="other" selected', false)
            ->assertSee('Em "Outros", diga o que foi pago.')
            ->assertSee('value="R$ 80,00"', false);
    }

    public function test_cost_is_edited(): void
    {
        $cost = TripCost::factory()->for($this->trip)->create(['type' => CostType::Other, 'description' => 'Ingressos', 'amount' => 380]);

        $this->get("/costs/{$cost->id}/edit?search=choco")->assertOk()
            ->assertSee('<form method="POST" action="'.url("/costs/{$cost->id}").'?search=choco"', false)
            ->assertSee('<a href="'.url("/trips/{$this->trip->id}/costs").'?search=choco" aria-label="Fechar" data-discard>', false)
            ->assertSee('<option value="other" selected', false)
            ->assertSee('value="Ingressos"', false)
            ->assertSee('value="R$ 380,00"', false)
            ->assertSee('aria-label="Deletar custo"', false)
            ->assertSee('Salvar alterações');

        $this->put("/costs/{$cost->id}?search=choco", ['type' => 'lodging', 'description' => '', 'amount' => 'R$ 400,00'])
            ->assertRedirect("/trips/{$this->trip->id}/costs?search=choco")
            ->assertSessionHas('success', 'Custo atualizado.');

        $cost->refresh();
        $this->assertSame([CostType::Lodging, null, '400.00'], [$cost->type, $cost->description, $cost->amount]);
    }

    public function test_cost_is_deleted_after_a_confirmation(): void
    {
        $cost = TripCost::factory()->for($this->trip)->create(['type' => CostType::Toll, 'amount' => 48.4]);

        $this->get("/trips/{$this->trip->id}/costs")->assertSeeInOrder(['R$ 48,40 com Ped', 'Deletar custo', 'Esta ação não pode ser desfeita.']);

        $this->delete("/costs/{$cost->id}?search=choco")
            ->assertRedirect("/trips/{$this->trip->id}/costs?search=choco")
            ->assertSessionHas('success', 'Custo deletado.');

        $this->assertModelMissing($cost);
        $this->assertModelExists($this->trip);
    }

    #[TestWith([TripStatus::InProgress, '2026-12-28 15:00'])]
    #[TestWith([TripStatus::Completed, '2026-12-01 15:00'], 'a conta do posto pode chegar depois')]
    #[TestWith([TripStatus::Canceled, '2026-12-28 15:00'], 'o hotel pode não devolver')]
    public function test_every_trip_accepts_costs(TripStatus $status, string $departure): void
    {
        $this->trip->update(['status' => $status, 'departure_at' => $departure]);

        $this->get('/trips')->assertSee("/trips/{$this->trip->id}/costs");
        $this->post("/trips/{$this->trip->id}/costs", ['type' => 'fuel', 'amount' => '10'])->assertSessionHas('success');
        $this->put('/costs/'.TripCost::sole()->id, ['type' => 'fuel', 'amount' => '20'])->assertSessionHas('success');

        $this->get("/trips/{$this->trip->id}/costs")->assertOk()->assertSee('R$ 20,00');
    }

    public function test_trip_with_costs_is_only_deleted_after_them(): void
    {
        $cost = TripCost::factory()->for($this->trip)->create();

        $this->delete("/trips/{$this->trip->id}?search=choco")
            ->assertRedirect('/trips?search=choco')
            ->assertSessionHas('error', 'A viagem ChocoFest tem custos cadastrados e não pode ser deletada.');
        $this->assertModelExists($this->trip);

        $this->delete("/costs/{$cost->id}");
        $this->delete("/trips/{$this->trip->id}")->assertSessionHas('success', 'Viagem deletada.');
    }

    public function test_log_says_what_changed_and_in_which_trip(): void
    {
        $this->post("/trips/{$this->trip->id}/costs", ['type' => 'fuel', 'amount' => '800']);
        $cost = TripCost::sole();
        $this->put("/costs/{$cost->id}", ['type' => 'other', 'description' => 'Ingressos', 'amount' => '850,90']);
        $this->put("/costs/{$cost->id}", ['type' => 'other', 'description' => 'Ingressos', 'amount' => '850,90']);
        $this->delete("/costs/{$cost->id}");

        $activities = Activity::where('module', ActivityModule::Costs)->orderBy('id')->get();

        $this->assertSame([
            [ActivityAction::Created, 'Cadastrou o custo de R$ 800,00 com Combustível na viagem ChocoFest - 28/12/2026', null],
            [ActivityAction::Updated, 'Editou o custo de R$ 850,90 com Ingressos na viagem ChocoFest - 28/12/2026', "Tipo: de Combustível para Outros\nDescrição: de vazio para Ingressos\nValor: de R$ 800,00 para R$ 850,90"],
            [ActivityAction::Deleted, 'Deletou o custo de R$ 850,90 com Ingressos na viagem ChocoFest - 28/12/2026', "Tipo: Outros\nDescrição: Ingressos\nValor: R$ 850,90"],
        ], $activities->map(fn (Activity $activity) => [$activity->action, $activity->description, $activity->details])->all());
        $this->assertSame(['Maria Reis'], $activities->pluck('user_name')->unique()->all());

        $this->get('/activities?module=trip_costs&search=ingressos')->assertOk()->assertSee('<option value="trip_costs" selected', false)->assertSee('Deletou o custo de R$ 850,90');
    }

    public function test_number_of_queries_does_not_grow_with_the_costs(): void
    {
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get("/trips/{$this->trip->id}/costs")->assertOk();

            return count(DB::getQueryLog());
        };

        TripCost::factory()->for($this->trip)->create();
        $before = $count();
        TripCost::factory()->count(4)->for($this->trip)->create();

        $this->assertSame($before, $count());
    }

    public function test_unknown_trip_or_cost_is_not_found(): void
    {
        foreach (['/trips/99999/costs', '/trips/abc/costs', '/trips/99999/costs/create', '/costs/99999/edit', '/costs/abc/edit', '/costs/99999999999999999999/edit'] as $path) {
            $this->get($path)->assertNotFound();
        }

        $this->post('/trips/99999/costs', ['type' => 'fuel', 'amount' => '10'])->assertNotFound();
        $this->put('/costs/99999', ['type' => 'fuel', 'amount' => '10'])->assertNotFound();
        $this->delete('/costs/99999')->assertNotFound();
    }

    public function test_visitors_see_and_change_nothing(): void
    {
        $cost = TripCost::factory()->for($this->trip)->create(['amount' => 70]);
        $this->post('/logout');

        $this->get("/trips/{$this->trip->id}/costs")->assertRedirect('/login');
        $this->get("/costs/{$cost->id}/edit")->assertRedirect('/login');
        $this->post("/trips/{$this->trip->id}/costs", ['type' => 'fuel', 'amount' => '10'])->assertRedirect('/login');
        $this->put("/costs/{$cost->id}", ['type' => 'fuel', 'amount' => '10'])->assertRedirect('/login');
        $this->delete("/costs/{$cost->id}")->assertRedirect('/login');

        $this->assertSame('70.00', TripCost::sole()->amount);
    }
}
