<?php

namespace App\Http\Requests;

use App\Enums\ActivityAction;
use App\Enums\ActivityModule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListActivitiesRequest extends FormRequest
{
    /**
     * Um filtro inválido no endereço volta para a lista completa.
     */
    protected $redirectRoute = 'activities.index';

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'user' => ['nullable', 'integer', 'digits_between:1,18'],
            'action' => ['nullable', Rule::enum(ActivityAction::class)],
            'module' => ['nullable', Rule::enum(ActivityModule::class)],
            'from' => ['bail', 'nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
            'until' => ['bail', 'nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
        ];
    }

    /**
     * Palavras da busca. Cada uma pode estar em uma coluna, como em "maria chocofest".
     *
     * @return list<string>
     */
    public function words(): array
    {
        return array_values(array_filter(explode(' ', (string) $this->validated('search')), filled(...)));
    }

    public function isFiltering(): bool
    {
        return array_filter($this->validated(), filled(...)) !== [];
    }
}
