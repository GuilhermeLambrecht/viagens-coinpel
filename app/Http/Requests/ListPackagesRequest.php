<?php

namespace App\Http\Requests;

use App\Enums\PackageItem;
use App\Enums\TripStatus;
use Illuminate\Validation\Rule;

class ListPackagesRequest extends ListRequest
{
    protected $redirectRoute = 'packages.index';

    protected function filters(): array
    {
        return [
            'item' => ['nullable', Rule::enum(PackageItem::class)],
            'status' => ['nullable', Rule::enum(TripStatus::class)],
        ];
    }
}
