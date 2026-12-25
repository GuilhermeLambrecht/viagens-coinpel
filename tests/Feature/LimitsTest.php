<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Os limites que o navegador já respeita, conferidos também no servidor. Sem eles, o banco recusaria com um erro 500.
 */
class LimitsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /**
     * @param  list<string>  $fields
     */
    #[TestWith(['clients', ['name', 'city'], 255])]
    #[TestWith(['drivers', ['name', 'street', 'city'], 255])]
    #[TestWith(['drivers', ['registration_number', 'rg'], 20])]
    #[TestWith(['drivers', ['street_number'], 10])]
    #[TestWith(['packages', ['name'], 255])]
    #[TestWith(['trips', ['name', 'origin', 'destination'], 255])]
    #[TestWith(['users', ['name'], 255])]
    #[TestWith(['vehicles', ['name', 'model', 'chassis'], 255])]
    public function test_text_has_the_size_of_its_field(string $module, array $fields, int $limit): void
    {
        $this->post("/{$module}", array_fill_keys($fields, str_repeat('é', $limit + 1)))->assertSessionHasErrors($fields);

        session()->forget('errors');

        $this->post("/{$module}", array_fill_keys($fields, str_repeat('é', $limit)))->assertSessionDoesntHaveErrors($fields);
    }

    #[TestWith(['clients'])]
    #[TestWith(['drivers'])]
    #[TestWith(['users'])]
    public function test_email_has_the_size_of_its_field(string $module): void
    {
        $email = fn (int $length) => 'a@'.implode('.', str_split(str_repeat('b', $length - 7), 60)).'.com';
        $long = str_pad($email(250), 256, 'm');

        $this->assertSame(256, strlen($long));
        $this->post("/{$module}", ['email' => $long])->assertSessionHasErrors('email');
    }

    #[TestWith(['activities', 'user=abc'])]
    #[TestWith(['activities', 'from=ontem'])]
    #[TestWith(['contracts', 'trip_status=x'])]
    #[TestWith(['packages', 'status=x'])]
    #[TestWith(['trips', 'rule=x'])]
    #[TestWith(['trips', 'from=2026-13-01'])]
    #[TestWith(['vehicles', 'seat_type=x'])]
    public function test_invalid_filter_goes_back_to_the_whole_list(string $list, string $filter): void
    {
        $this->get("/{$list}?{$filter}")->assertRedirect("/{$list}")->assertSessionHasErrors(strstr($filter, '=', true));
    }

    #[TestWith(['clients'])]
    #[TestWith(['drivers'])]
    public function test_filter_with_a_very_long_city_goes_back_to_the_whole_list(string $list): void
    {
        $this->get("/{$list}?city=".str_repeat('a', 256))->assertRedirect("/{$list}")->assertSessionHasErrors('city');
    }
}
