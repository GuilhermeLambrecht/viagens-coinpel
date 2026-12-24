<?php

namespace App\Http\Requests;

use App\Enums\TripRule;
use App\Enums\TripStatus;
use Illuminate\Validation\Rule;

class ListTripsRequest extends ListRequest
{
    protected $redirectRoute = 'trips.index';

    protected function filters(): array
    {
        return [
            'status' => ['nullable', Rule::enum(TripStatus::class)],
            'rule' => ['nullable', Rule::enum(TripRule::class)],
            ...$this->periodFilters(),
        ];
    }
}
