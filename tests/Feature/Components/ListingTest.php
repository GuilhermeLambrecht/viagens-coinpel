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

    public function test_filter_button_shows_when_a_filter_is_on(): void
    {
        $toolbar = fn (array $activeFilters) => $this->blade(
            '<x-toolbar action="/users" search-label="Pesquisar usuário" :$activeFilters><x-slot:filters>Situação</x-slot:filters></x-toolbar>',
            ['activeFilters' => $activeFilters],
        );

        $toolbar([])->assertDontSee('filtro ligado');
        $toolbar(['search' => 'maria'])->assertDontSee('filtro ligado');
        $toolbar(['search' => 'maria', 'status' => 'blocked'])->assertSee('(filtro ligado)');
    }

    public function test_row_actions_open_from_a_button_and_link_to_the_edit_page(): void
    {
        $this->blade('<x-row-actions><x-row-actions.edit url="/users/2/edit">Editar usuário</x-row-actions.edit></x-row-actions>')
            ->assertSee('<button type="button" aria-label="Ações" x-bind="toggle">', false)
            ->assertSee('<a href="/users/2/edit"', false)
            ->assertSee('Editar usuário');
    }

    public function test_table_cell_carries_its_label_for_small_screens(): void
    {
        $this->blade('<x-table.cell label="E-mail">maria@example.com</x-table.cell>')
            ->assertSeeInOrder(['E-mail:', 'maria@example.com']);
    }
}
