<?php

namespace App\Http\Requests;

use App\Enums\ContractStatus;
use App\Enums\TripStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListContractsRequest extends FormRequest
{
    /**
     * Um filtro inválido no endereço volta para a lista completa.
     */
    protected $redirectRoute = 'contracts.index';

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(ContractStatus::class)],
            'trip_status' => ['nullable', Rule::enum(TripStatus::class)],
        ];
    }
}
