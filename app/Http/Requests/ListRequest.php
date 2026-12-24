<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Busca e filtros de uma lista. Cada lista diz os seus filtros e, em $redirectRoute, o próprio endereço:
 * um filtro inválido volta para a lista completa.
 */
abstract class ListRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:255'], ...$this->filters()];
    }

    /**
     * @return array<string, list<mixed>>
     */
    abstract protected function filters(): array;
}
