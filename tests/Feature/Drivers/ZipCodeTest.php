<?php

namespace Tests\Feature\Drivers;

use App\Models\Driver;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ZipCodeTest extends TestCase
{
    use RefreshDatabase;

    private const PELOTAS = [
        'cep' => '96015-190', 'logradouro' => 'Rua Major Cícero Góes Monteiro', 'bairro' => 'Centro', 'localidade' => 'Pelotas', 'uf' => 'RS',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_address_is_found_and_only_the_zip_code_is_sent(): void
    {
        Http::fake(['*' => Http::response(self::PELOTAS)]);

        $this->getJson('/zip-codes/96015190')
            ->assertOk()
            ->assertExactJson(['street' => 'Rua Major Cícero Góes Monteiro', 'city' => 'Pelotas', 'state' => 'RS']);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && $request->url() === 'https://viacep.com.br/ws/96015190/json/'
            && $request->body() === '');
    }

    public function test_zip_code_of_a_whole_city_comes_without_a_street(): void
    {
        Http::fake(['*' => Http::response(['logradouro' => '', 'localidade' => 'Capão do Leão', 'uf' => 'RS'])]);

        $this->getJson('/zip-codes/96160000')->assertOk()->assertExactJson(['street' => '', 'city' => 'Capão do Leão', 'state' => 'RS']);
    }

    public function test_unknown_zip_code_is_not_found(): void
    {
        Http::fake(['*' => Http::response(['erro' => 'true'])]);

        $this->getJson('/zip-codes/99999999')->assertNotFound();
    }

    #[DataProvider('unavailableService')]
    public function test_unavailable_service_is_not_an_unknown_zip_code(Closure $response): void
    {
        Http::fake(['*' => $response()]);

        $this->getJson('/zip-codes/96015190')->assertServiceUnavailable();
    }

    public function test_slow_service_is_waited_for_three_seconds_at_most(): void
    {
        $timeout = null;

        Http::fake(function (Request $request, array $options) use (&$timeout) {
            $timeout = $options['timeout'];

            return Http::response(self::PELOTAS);
        });

        $this->getJson('/zip-codes/96015190')->assertOk();

        $this->assertSame(3, $timeout);
    }

    public function test_search_works_again_when_the_service_is_back(): void
    {
        Http::fakeSequence()->pushStatus(500)->push(self::PELOTAS);

        $this->getJson('/zip-codes/96015190')->assertServiceUnavailable();
        $this->getJson('/zip-codes/96015190')->assertOk();
    }

    #[TestWith(['9601519'])]
    #[TestWith(['960151900'])]
    #[TestWith(['96015-19'])]
    #[TestWith(['9601519a'])]
    public function test_other_formats_are_never_sent_to_the_service(string $zipCode): void
    {
        Http::fake();

        $this->getJson("/zip-codes/{$zipCode}")->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_search_requires_login(): void
    {
        Http::fake();
        auth()->logout();

        $this->getJson('/zip-codes/96015190')->assertUnauthorized();
        $this->get('/zip-codes/96015190')->assertRedirect('/login');

        Http::assertNothingSent();
    }

    public function test_driver_with_an_unknown_zip_code_is_not_saved(): void
    {
        Http::fake(['*' => Http::response(['erro' => 'true'])]);

        $this->post('/drivers', $this->driverData(['zip_code' => '99999999']))
            ->assertSessionHasErrors(['zip_code' => 'Este CEP não existe.']);

        $this->assertDatabaseEmpty('drivers');
    }

    #[DataProvider('unavailableService')]
    public function test_driver_is_saved_with_the_typed_address_when_the_service_is_unavailable(Closure $response): void
    {
        Http::fake(['*' => $response()]);

        $this->post('/drivers', $this->driverData(['street' => 'Rua Digitada', 'city' => 'Rio Grande']))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('drivers', ['zip_code' => '96015190', 'street' => 'Rua Digitada', 'city' => 'Rio Grande']);
    }

    public function test_address_found_by_the_zip_code_can_be_corrected(): void
    {
        Http::fake(['*' => Http::response(self::PELOTAS)]);

        $this->post('/drivers', $this->driverData(['street' => 'Rua Corrigida']))->assertSessionHasNoErrors();

        $this->assertSame('Rua Corrigida', Driver::sole()->street);
    }

    public function test_saving_after_the_search_does_not_ask_again(): void
    {
        Http::fake(['*' => Http::response(self::PELOTAS)]);

        $this->getJson('/zip-codes/96015190')->assertOk();
        $this->post('/drivers', $this->driverData())->assertSessionHasNoErrors();

        Http::assertSentCount(1);
    }

    public function test_zip_code_the_search_did_not_find_is_not_asked_again_when_saving(): void
    {
        Http::fake(['*' => Http::response(['erro' => 'true'])]);

        $this->getJson('/zip-codes/99999999')->assertNotFound();
        $this->getJson('/zip-codes/99999999')->assertNotFound();
        $this->post('/drivers', $this->driverData(['zip_code' => '99999999']))->assertSessionHasErrors('zip_code');

        Http::assertSentCount(1);
    }

    public function test_saving_does_not_wait_again_for_a_service_that_just_failed(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        // Outro CEP que falhou não vale para este.
        $this->getJson('/zip-codes/96015190')->assertServiceUnavailable();
        $this->post('/drivers', $this->driverData(['zip_code' => '96015190']))->assertSessionHasNoErrors();
        Http::assertSentCount(1);

        $this->post('/drivers', $this->driverData(['zip_code' => '96160000']))->assertSessionHasNoErrors();
        Http::assertSentCount(2);
    }

    public function test_zip_code_found_to_be_unknown_after_a_failure_is_refused(): void
    {
        Http::fakeSequence()->pushStatus(500)->push(['erro' => 'true']);

        $this->getJson('/zip-codes/99999999')->assertServiceUnavailable();
        $this->getJson('/zip-codes/99999999')->assertNotFound();

        $this->post('/drivers', $this->driverData(['zip_code' => '99999999']))->assertSessionHasErrors('zip_code');
    }

    public function test_service_is_asked_again_when_saving_half_an_hour_after_it_failed(): void
    {
        Http::fakeSequence()->pushStatus(500)->push(['erro' => 'true']);

        $this->getJson('/zip-codes/99999999')->assertServiceUnavailable();
        $this->travel(31)->minutes();

        $this->post('/drivers', $this->driverData(['zip_code' => '99999999']))->assertSessionHasErrors('zip_code');
    }

    public function test_only_a_changed_zip_code_is_checked_when_editing(): void
    {
        Http::fake(['*' => Http::response(['erro' => 'true'])]);
        $driver = Driver::factory()->create(['zip_code' => '99999999']);

        $this->put("/drivers/{$driver->id}", $this->driverData(['zip_code' => '99999-999', 'name' => 'Nome Novo']))->assertSessionHasNoErrors();

        $this->assertSame('Nome Novo', $driver->refresh()->name);
        Http::assertNothingSent();

        $this->put("/drivers/{$driver->id}", $this->driverData(['zip_code' => '88888888']))->assertSessionHasErrors('zip_code');
    }

    public function test_form_searches_the_address(): void
    {
        $this->get('/drivers/create')->assertOk()->assertSee('x-data="zipCode(', false)->assertSee('@input="search($el)"', false);
    }

    /**
     * @return array<string, array{Closure}>
     */
    public static function unavailableService(): array
    {
        return [
            'sem conexão ou lento' => [fn () => Http::failedConnection()],
            'erro do serviço' => [fn () => Http::response('', 500)],
            'limite de consultas' => [fn () => Http::response('', 429)],
            'página no lugar da resposta' => [fn () => Http::response('<html>Em manutenção</html>')],
            'resposta incompleta' => [fn () => Http::response(['logradouro' => 'Rua'])],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function driverData(array $overrides = []): array
    {
        return [
            ...Driver::factory()->withoutLicense()->raw(['state' => 'RS']),
            'has_license' => '0',
            ...$overrides,
        ];
    }
}
