<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Para um envio que sai de uma janela de confirmação. Ela já fechou quando a página volta, então o problema aparece como um aviso.
 */
trait ShowsProblemAsNotice
{
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(back()->with('error', $validator->errors()->first()));
    }
}
