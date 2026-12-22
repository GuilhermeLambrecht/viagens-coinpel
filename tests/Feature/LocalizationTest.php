<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Validator;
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
}
