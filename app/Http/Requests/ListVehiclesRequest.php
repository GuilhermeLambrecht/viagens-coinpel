<?php

namespace App\Http\Requests;

use App\Enums\SeatType;
use App\Enums\VehicleType;
use Illuminate\Validation\Rule;

class ListVehiclesRequest extends ListRequest
{
    protected $redirectRoute = 'vehicles.index';

    protected function filters(): array
    {
        return [
            'type' => ['nullable', Rule::enum(VehicleType::class)],
            'seat_type' => ['nullable', Rule::enum(SeatType::class)],
        ];
    }
}
