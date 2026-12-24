<?php

namespace App\Http\Requests;

use App\Enums\State;
use Illuminate\Validation\Rule;

class ListClientsRequest extends ListRequest
{
    protected $redirectRoute = 'clients.index';

    protected function filters(): array
    {
        return [
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', Rule::enum(State::class)],
        ];
    }
}
