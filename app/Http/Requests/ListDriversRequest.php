<?php

namespace App\Http\Requests;

use App\Enums\State;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListDriversRequest extends FormRequest
{
    /**
     * Um filtro inválido no endereço volta para a lista completa.
     */
    protected $redirectRoute = 'drivers.index';

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', Rule::enum(State::class)],
        ];
    }
}
