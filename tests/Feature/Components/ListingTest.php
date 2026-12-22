<?php

namespace Tests\Feature\Components;

use Illuminate\Foundation\Testing\Concerns\InteractsWithViews;
use Tests\TestCase;

class ListingTest extends TestCase
{
    use InteractsWithViews;

    public function test_drawer_closes_back_to_the_given_address(): void
    {
        $this->blade('<x-drawer title="Usuário" close-url="/users">Conteúdo</x-drawer>')
            ->assertSee('role="dialog"', false)
            ->assertSee('aria-label="Fechar"', false)
            ->assertSee('href="/users"', false);
    }

    public function test_toolbar_keeps_the_searched_text(): void
    {
        request()->merge(['search' => 'maria']);

        $this->blade('<x-toolbar action="/users" add-url="/users/create" add-label="Adicionar usuário" search-label="Pesquisar usuário" />')
            ->assertSee('+ Adicionar usuário')
            ->assertSee('value="maria"', false)
            ->assertDontSee('Filtrar');
    }

    public function test_table_cell_carries_its_label_for_small_screens(): void
    {
        $this->blade('<x-table.cell label="E-mail">maria@example.com</x-table.cell>')
            ->assertSeeInOrder(['E-mail:', 'maria@example.com']);
    }
}
