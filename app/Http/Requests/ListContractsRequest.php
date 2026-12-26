<?php

namespace App\Http\Requests;

use App\Enums\ContractStatus;
use App\Enums\TripStatus;
use Illuminate\Validation\Rule;

class ListContractsRequest extends ListRequest
{
    protected $redirectRoute = 'contracts.index';

    protected function filters(): array
    {
        return [
            'status' => ['nullable', Rule::in(array_keys(ContractStatus::filterOptions()))],
            'trip_status' => ['nullable', Rule::enum(TripStatus::class)],
            'seller' => $this->userFilter(),
        ];
    }
}
