<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Contract;
use App\Models\Driver;
use App\Models\Package;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * O que nenhum navegador envia, mas alguém pode montar: a resposta é uma mensagem normal, e não um erro 500.
 */
class TamperedRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[TestWith(['clients', Client::class])]
    #[TestWith(['contracts', Contract::class])]
    #[TestWith(['drivers', Driver::class])]
    #[TestWith(['packages', Package::class])]
    #[TestWith(['trips', Trip::class])]
    #[TestWith(['users', User::class])]
    #[TestWith(['vehicles', Vehicle::class])]
    public function test_list_in_the_place_of_a_text_is_refused_and_the_form_opens_again(string $module, string $model): void
    {
        $record = $model::factory()->create();

        foreach (["/{$module}/create" => ['post', "/{$module}"], "/{$module}/{$record->id}/edit" => ['put', "/{$module}/{$record->id}"]] as $page => [$method, $path]) {
            preg_match_all('/<(?:input|select)\b[^>]*\bname="(\w+)(?:\[\])?"/', $this->get($page)->getContent(), $matches);
            $fields = array_diff($matches[1], ['_token', '_method', 'version', 'photo', 'search', 'page']);

            $this->assertNotEmpty($fields);

            $this->from($page)->{$method}($path, array_fill_keys($fields, ['a' => ['b']]))->assertRedirect($page)->assertSessionHasErrors();
            $this->get($page)->assertOk();
        }
    }

    public function test_list_in_the_place_of_the_version_is_refused(): void
    {
        $client = Client::factory()->create();
        $page = "/clients/{$client->id}/edit";

        $this->from($page)->put("/clients/{$client->id}", ['version' => ['a']])->assertRedirect($page)->assertSessionHas('error');
        $this->get($page)->assertOk();
    }

    #[TestWith(['packages', 'items', 'lodging'])]
    #[TestWith(['vehicles', 'amenities', 'internet'])]
    public function test_options_with_a_key_are_refused(string $module, string $field, string $option): void
    {
        foreach (['a', "\0", "\xFF"] as $key) {
            $this->from("/{$module}/create")->post("/{$module}", [$field => [$key => $option]])->assertRedirect("/{$module}/create")->assertSessionHasErrors($field);
            $this->get("/{$module}/create")->assertOk();
        }
    }

    public function test_list_in_the_place_of_a_filter_is_ignored(): void
    {
        foreach (['activities', 'clients', 'contracts', 'drivers', 'packages', 'trips', 'users', 'vehicles'] as $list) {
            preg_match_all('/<(?:input|select)\b[^>]*\bname="(\w+)"/', $this->get("/{$list}")->assertOk()->getContent(), $matches);
            $filters = array_diff($matches[1], ['_token', '_method']);

            $this->assertContains('search', $filters);

            foreach ($filters as $filter) {
                $this->followingRedirects()->get("/{$list}?{$filter}[]=a")->assertOk();
            }
        }
    }

    #[TestWith(['%FF'])]
    #[TestWith(['%00'])]
    #[TestWith(['ana%C3'])]
    public function test_search_with_invalid_characters_opens_the_list(string $search): void
    {
        foreach (['activities', 'clients', 'contracts', 'drivers', 'packages', 'trips', 'users', 'vehicles'] as $list) {
            $this->get("/{$list}?search={$search}")->assertOk();
        }

        $this->assertLessThan(500, $this->getJson("/clients/search?search={$search}")->status());
    }

    public function test_invalid_characters_are_taken_out_of_what_is_saved(): void
    {
        $client = Client::factory()->create();

        $this->put("/clients/{$client->id}", [...$client->toArray(), 'name' => "Ana\0 Paula\xFF"])->assertSessionHasNoErrors();

        $this->assertSame('Ana Paula?', $client->refresh()->name);
    }

    public function test_api_login_with_invalid_characters_is_refused(): void
    {
        $this->postJson('/api/login', ['email' => ['a'], 'password' => 'x'])->assertUnprocessable();
        $this->post('/api/login', ['email' => "ana\0@example.com", 'password' => "x\xFF"])->assertUnprocessable();
    }

    #[TestWith(['99999999999999999999|abc'])]
    #[TestWith(['a|abc'])]
    #[TestWith(['abc'])]
    public function test_malformed_api_token_is_refused(string $token): void
    {
        Auth::logout();

        $this->withToken($token)->getJson('/api/trips')->assertUnauthorized();
    }
}
