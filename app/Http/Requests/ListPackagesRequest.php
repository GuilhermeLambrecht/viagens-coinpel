<?php

namespace App\Http\Requests;

use App\Enums\PackageItem;
use App\Enums\TripStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListPackagesRequest extends FormRequest
{
    /**
     * Um filtro inválido no endereço volta para a lista completa.
     */
    protected $redirectRoute = 'packages.index';

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'item' => ['nullable', Rule::enum(PackageItem::class)],
            'status' => ['nullable', Rule::enum(TripStatus::class)],
        ];
    }
}
