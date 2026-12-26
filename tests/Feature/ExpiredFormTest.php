<?php

namespace Tests\Feature;

use App\Enums\Amenity;
use App\Enums\ContractStatus;
use App\Enums\PackageItem;
use App\Models\Contract;
use App\Models\Package;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * O que acontece quando a página ficou aberta por mais tempo do que a sessão dura.
 */
class ExpiredFormTest extends TestCase
{
    use RefreshDatabase;

    private const NOTHING_SAVED = 'A página ficou muito tempo parada, e nada foi salvo.';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['email' => 'maria@example.com', 'password' => 'senha-segura-1']);

        // Nos testes, o Laravel aceita qualquer formulário. Fora do ambiente "testing", ele confere se a página venceu.
        $this->app['env'] = 'production';
    }

    public function test_typed_data_is_back_after_the_login(): void
    {
        $this->sendExpired('post', '/clients', ['name' => 'Ana Paula', 'city' => 'Pelotas'], from: '/clients/create')->assertRedirect('/login');
        $this->get('/login')->assertSee('Sua sessão terminou. Entre de novo para continuar de onde parou.');

        // Errar a senha no caminho não perde os dados.
        $this->login('errada')->assertSessionHasErrors('email');
        $this->login('senha-segura-1')->assertRedirect('/clients/create');

        $this->get('/clients/create')
            ->assertSee('value="Ana Paula"', false)
            ->assertSee('value="Pelotas"', false)
            ->assertSee(self::NOTHING_SAVED);

        $this->assertDatabaseEmpty('clients');
        $this->get('/clients/create')->assertDontSee('Ana Paula')->assertDontSee(self::NOTHING_SAVED);
    }

    public function test_who_is_still_logged_in_goes_straight_back_to_the_form(): void
    {
        $this->actingAs($this->user);

        $page = '/clients/create?search=ana+maria&page=1';

        $this->sendExpired('post', '/clients', ['name' => 'Ana Paula'], from: $page)->assertRedirect($page);
        $this->get($page)->assertSee('value="Ana Paula"', false)->assertSee(self::NOTHING_SAVED);
    }

    public function test_options_come_back_as_they_were_left(): void
    {
        $this->actingAs($this->user);

        $vehicle = Vehicle::factory()->create(['amenities' => [Amenity::Internet]]);
        $page = "/vehicles/{$vehicle->id}/edit";

        $this->assertStringContainsString(' checked', $this->get($page)->getContent());

        $this->sendExpired('put', "/vehicles/{$vehicle->id}", ['name' => 'Ônibus 7'], from: $page);

        $this->assertStringNotContainsString(' checked', $this->get($page)->assertSee('value="Ônibus 7"', false)->getContent());

        $package = Package::factory()->create(['items' => [PackageItem::cases()[0]]]);
        $page = "/packages/{$package->id}/edit";

        $this->sendExpired('put', "/packages/{$package->id}", ['name' => 'Pacote 7'], from: $page);

        $this->assertStringNotContainsString(' checked', $this->get($page)->assertSee('value="Pacote 7"', false)->getContent());
    }

    public function test_photo_has_to_be_chosen_again(): void
    {
        $this->actingAs($this->user);

        $this->get('/drivers/create')->assertDontSee('Se tinha escolhido uma foto');
        $this->sendExpired('post', '/drivers', ['name' => 'Carlos', 'photo' => UploadedFile::fake()->image('carlos.jpg')], from: '/drivers/create')
            ->assertSessionMissing('expired_form.input.photo');
        $this->get('/drivers/create')->assertSee('value="Carlos"', false)->assertSee('Se tinha escolhido uma foto, escolha de novo.');
    }

    public function test_passwords_are_never_kept(): void
    {
        $this->actingAs($this->user);

        $page = "/users/{$this->user->id}/edit";

        $this->sendExpired('put', "/users/{$this->user->id}", ['name' => 'Maria', 'password' => 'segredo-1', 'current_password' => 'segredo-2', 'password_confirmation' => 'segredo-3'], from: $page);

        $this->assertStringNotContainsString('segredo', json_encode(session()->all()));
        $this->get($page)->assertSee('value="Maria"', false)->assertSee('Se tinha digitado uma senha, digite de novo.');
    }

    public function test_window_of_a_payment_does_not_come_back_filled(): void
    {
        $this->actingAs($this->user);

        $contract = Contract::factory()->create();
        $payment = $contract->payments()->sole();

        $this->sendExpired('post', "/payments/{$payment->id}/receipt", ['payment_method' => 'cash'], from: '/contracts')->assertRedirect('/contracts');

        // A mesma janela pode ser aberta para outro pagamento.
        $this->get('/contracts')->assertSee(self::NOTHING_SAVED)->assertSee('<option value="cash" >Dinheiro</option>', false);
        $this->assertFalse($payment->refresh()->isReceived());
    }

    public function test_windows_of_a_refund_do_not_come_back_filled(): void
    {
        $this->actingAs($this->user);

        $contract = Contract::factory()->create(['price' => 200, 'status' => ContractStatus::Paid]);
        $contract->update(['status' => ContractStatus::Canceled, 'cancellation_fee' => 20]);
        $page = "/contracts/{$contract->id}/edit";

        $this->sendExpired('post', "/contracts/{$contract->id}/refund", ['refund_method' => 'cash', 'refund_amount' => '180.00'], from: $page)->assertRedirect($page);
        $this->get($page)->assertSee(self::NOTHING_SAVED)->assertDontSee('<option value="cash" selected', false)->assertSee('unsavedChanges(false)', false);

        $this->sendExpired('put', "/contracts/{$contract->id}/cancellation-fee", ['fee' => 'R$ 77,00'], from: $page)->assertRedirect($page);
        $this->get($page)->assertSee(self::NOTHING_SAVED)->assertDontSee('77,00');

        $this->assertSame([null, '20.00'], [$contract->refresh()->refund, $contract->cancellation_fee]);
    }

    public function test_cost_of_a_trip_comes_back_with_its_value(): void
    {
        $this->actingAs($this->user);

        $trip = Trip::factory()->create();
        $page = "/trips/{$trip->id}/costs/create?search=choco";

        $this->sendExpired('post', "/trips/{$trip->id}/costs?search=choco", ['type' => 'other', 'description' => 'Ingressos', 'amount' => 'R$ 380,00'], from: $page)->assertRedirect($page);

        $this->get($page)
            ->assertSee(self::NOTHING_SAVED)
            ->assertSee('<option value="other" selected', false)
            ->assertSee('value="Ingressos"', false)
            ->assertSee('value="R$ 380,00"', false);
        $this->assertDatabaseEmpty('trip_costs');
    }

    public function test_data_never_shows_up_in_another_form(): void
    {
        $this->actingAs($this->user);

        $this->sendExpired('post', '/clients', ['name' => 'Ana Paula'], from: '/clients/create');

        $this->get('/drivers/create')->assertDontSee('Ana Paula')->assertDontSee(self::NOTHING_SAVED);
        $this->get('/clients/create')->assertDontSee('Ana Paula');
    }

    public function test_login_page_left_open_asks_only_for_the_password(): void
    {
        $this->sendExpired('post', '/login', ['email' => 'maria@example.com', 'password' => 'senha-segura-1'], from: '/login')->assertRedirect('/login');

        $this->get('/login')
            ->assertSee('A página ficou muito tempo parada. Entre de novo.')
            ->assertSee('value="maria@example.com"', false);
    }

    public function test_page_left_open_still_logs_out_on_the_first_click(): void
    {
        $this->actingAs($this->user);

        $this->sendExpired('post', '/logout', [], from: '/trips')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_form_sent_from_another_site_is_refused(): void
    {
        $this->actingAs($this->user);

        foreach (['https://example.com/clients/create', url('/').'.example.com/', null] as $page) {
            $this->post('/clients', ['name' => 'Ana Paula'], array_filter(['referer' => $page]))->assertStatus(419);
        }

        $this->get('/clients/create')->assertDontSee('Ana Paula');
        $this->assertDatabaseEmpty('clients');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function sendExpired(string $method, string $path, array $data, string $from): TestResponse
    {
        return $this->{$method}($path, ['_token' => 'vencido', ...$data], ['referer' => url($from)]);
    }

    private function login(string $password): TestResponse
    {
        return $this->post('/login', ['_token' => session()->token(), 'email' => 'maria@example.com', 'password' => $password], ['referer' => url('/login')]);
    }
}
