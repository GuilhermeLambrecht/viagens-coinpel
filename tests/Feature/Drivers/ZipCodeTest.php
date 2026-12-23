<?php

namespace Tests\Feature\Drivers;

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
}
