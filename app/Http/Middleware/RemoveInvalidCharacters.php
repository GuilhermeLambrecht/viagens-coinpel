<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/**
 * O navegador nunca envia estes caracteres, mas um endereço ou formulário adulterado pode trazer. O banco recusaria o texto, com um erro 500.
 */
class RemoveInvalidCharacters extends TransformsRequest
{
    protected function transform($key, $value): mixed
    {
        return is_string($value) ? str_replace("\0", '', mb_scrub($value)) : $value;
    }
}
