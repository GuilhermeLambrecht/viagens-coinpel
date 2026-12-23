<?php

namespace Tests\Feature\Components;

use Illuminate\Foundation\Testing\Concerns\InteractsWithViews;
use Tests\TestCase;

class FormTest extends TestCase
{
    use InteractsWithViews;

    public function test_input_shows_its_label_and_value(): void
    {
        $this->withViewErrors([])
            ->blade('<x-input name="name" label="Nome completo" value="Maria" />')
            ->assertSee('Nome completo:')
            ->assertSee('value="Maria"', false)
            ->assertDontSee('aria-invalid="true"', false);
    }

    public function test_input_shows_the_validation_error(): void
    {
        $this->withViewErrors(['name' => 'O campo nome é obrigatório.'])
            ->blade('<x-input name="name" label="Nome completo" />')
            ->assertSee('O campo nome é obrigatório.')
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_input_never_prints_a_password_back(): void
    {
        $this->withViewErrors([])
            ->blade('<x-input name="password" label="Senha" type="password" value="segredo" />')
            ->assertDontSee('segredo');
    }

    public function test_select_marks_the_current_option(): void
    {
        $this->withViewErrors([])
            ->blade('<x-select name="rule" label="Regra" value="college" :options="[\'tourism\' => \'Turismo\', \'college\' => \'Faculdade\']" />')
            ->assertSee('<option value="college" selected>Faculdade</option>', false)
            ->assertDontSee('<option value="tourism" selected>', false);
    }

    public function test_select_can_group_the_options(): void
    {
        $this->withViewErrors([])
            ->blade('<x-select name="purchase" label="Compra" value="5-3" :options="[[\'label\' => \'ChocoFest\', \'options\' => [5 => \'Avulsa\', \'5-3\' => \'Com hotel\']]]" />')
            ->assertSeeInOrder(['<optgroup label="ChocoFest" >', '<option value="5" >Avulsa</option>', '<option value="5-3" selected>Com hotel</option>', '</optgroup>'], false);
    }

    public function test_select_can_disable_a_group(): void
    {
        $this->withViewErrors([])
            ->blade('<x-select name="purchase" label="Compra" :options="[[\'label\' => \'ChocoFest\', \'disabled\' => true, \'options\' => [5 => \'Avulsa\']]]" />')
            ->assertSee('<optgroup label="ChocoFest" disabled>', false);
    }

    public function test_button_becomes_a_link_when_it_has_an_address(): void
    {
        $this->blade('<x-button href="/users">Voltar</x-button>')->assertSee('<a href="/users"', false);
        $this->blade('<x-button type="submit">Salvar</x-button>')->assertSee('type="submit"', false)->assertDontSee('<a ', false);
    }

    public function test_status_select_lists_the_options_with_their_colors(): void
    {
        $this->withViewErrors([])
            ->blade('<x-status-select name="status" label="Status" value="canceled" :options="[\'canceled\' => [\'label\' => \'Cancelada\', \'color\' => \'bg-danger\']]" />')
            ->assertSee('Cancelada')
            ->assertSee('bg-danger');
    }
}
