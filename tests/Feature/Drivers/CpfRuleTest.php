<?php

namespace Tests\Feature\Drivers;

use App\Rules\Cpf;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CpfRuleTest extends TestCase
{
    #[TestWith(['04824710006'])]
    #[TestWith(['52998224725'])]
    public function test_valid_numbers_pass(string $cpf): void
    {
        $this->assertTrue($this->passes($cpf));
    }

    #[TestWith(['04824710007'], 'último dígito errado')]
    #[TestWith(['04824710016'], 'primeiro dígito errado')]
    #[TestWith(['11111111111'], 'números iguais')]
    #[TestWith(['0482471000'], 'dez números')]
    #[TestWith(['048247100060'], 'doze números')]
    #[TestWith(['0482471000a'], 'letra')]
    #[TestWith([4824710006], 'não é texto')]
    public function test_invalid_numbers_fail(mixed $cpf): void
    {
        $this->assertFalse($this->passes($cpf));
    }

    private function passes(mixed $cpf): bool
    {
        return Validator::make(['cpf' => $cpf], ['cpf' => [new Cpf]])->passes();
    }
}
