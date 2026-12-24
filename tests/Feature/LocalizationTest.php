<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_dates_use_brasilia_time(): void
    {
        $this->assertSame('-03:00', now()->format('P'));
    }

    public function test_validation_messages_are_in_portuguese(): void
    {
        $validator = Validator::make([], ['email' => 'required']);

        $this->assertSame('O campo e-mail é obrigatório.', $validator->errors()->first('email'));
    }

    public function test_every_validation_rule_is_translated(): void
    {
        $english = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
        $portuguese = require lang_path('pt_BR/validation.php');

        $this->assertSame([], array_diff(array_keys($english), array_keys($portuguese), ['custom']));
    }

    #[TestWith([403, 'Acesso não permitido'])]
    #[TestWith([404, 'Página não encontrada'])]
    #[TestWith([405, 'Não foi possível abrir esta página'])]
    #[TestWith([419, 'Página expirada'])]
    #[TestWith([500, 'Erro no servidor'])]
    #[TestWith([503, 'Sistema em manutenção'])]
    public function test_error_pages_are_in_portuguese(int $status, string $message): void
    {
        Route::get('/error', fn () => abort($status));

        $this->get('/error')->assertStatus($status)
            ->assertSeeInOrder(['alt="COINPEL"', "Erro {$status}", $message, 'href="'.url('/').'"', 'Ir para o início'], false);
    }
}
