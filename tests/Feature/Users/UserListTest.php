<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UserListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['name' => 'Pedro', 'email' => 'pedro@example.com']));
    }

    public function test_users_are_listed_in_alphabetical_order(): void
    {
        User::factory()->create(['name' => 'Ricardo Martins', 'email' => 'ricardo@example.com']);
        User::factory()->create(['name' => 'Jones Radtke', 'email' => 'jones@example.com']);
        User::factory()->create(['name' => 'João Melo', 'email' => 'joao@example.com']);
        User::factory()->create(['name' => 'álvaro Costa', 'email' => 'alvaro@example.com']);

        $this->get('/users')->assertOk()->assertSeeInOrder([
            'Usuário', 'E-mail',
            'álvaro Costa', 'alvaro@example.com',
            'João Melo', 'joao@example.com',
            'Jones Radtke', 'jones@example.com',
            'pedro@example.com',
            'Ricardo Martins', 'ricardo@example.com',
        ]);
    }

    #[TestWith(['JOAO'])]
    #[TestWith(['João'])]
    #[TestWith(['melo'])]
    #[TestWith(['Contato@'])]
    public function test_search_finds_by_name_or_email_ignoring_case_and_accents(string $search): void
    {
        User::factory()->create(['name' => 'João Melo', 'email' => 'contato@example.com']);
        User::factory()->create(['name' => 'Ricardo Martins', 'email' => 'ricardo@example.com']);

        $this->get('/users?'.http_build_query(['search' => $search]))
            ->assertSee('João Melo')
            ->assertDontSee('Ricardo Martins');
    }

    #[TestWith(['%'])]
    #[TestWith(['_'])]
    #[TestWith(['\\'])]
    public function test_search_treats_wildcards_as_plain_text(string $search): void
    {
        $this->get('/users?'.http_build_query(['search' => $search]))->assertSee('Nenhum usuário encontrado.');
    }

    public function test_invalid_search_goes_back_to_the_full_list(): void
    {
        $this->get('/users?search[]=joao')->assertRedirect('/users');
    }

    public function test_pages_have_ten_users_and_keep_the_search(): void
    {
        User::factory()->count(10)->create();

        $this->get('/users')->assertSee('Página 1 de 2')->assertSee(route('users.index', ['page' => 2]));

        $this->get('/users?search=example')
            ->assertSee(route('users.index', ['search' => 'example', 'page' => 2]));
    }

    public function test_page_that_does_not_exist_shows_the_last_one(): void
    {
        $this->get('/users?page=99')->assertSee('pedro@example.com')->assertDontSee('Página');
    }
}
