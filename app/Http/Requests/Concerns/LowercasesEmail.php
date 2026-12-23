<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Support\Str;

trait LowercasesEmail
{
    /**
     * O Postgres diferencia maiúsculas de minúsculas, então o e-mail é sempre comparado e salvo em minúsculas.
     */
    private function lowercaseEmail(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }
}
