<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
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

    /**
     * Filtros "De" e "Até", para usar com o betweenDays().
     *
     * @return array<string, list<string>>
     */
    protected function periodFilters(): array
    {
        $day = ['bail', 'nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'];

        return ['from' => $day, 'until' => [...$day, 'after_or_equal:from']];
    }

    /**
     * O id de um usuário.
     *
     * @return list<string>
     */
    protected function userFilter(): array
    {
        return ['bail', 'nullable', 'integer', 'min:1'];
    }

    /**
     * A busca e os filtros que estão ligados.
     *
     * @return array<string, mixed>
     */
    public function activeFilters(): array
    {
        return array_filter($this->validated(), filled(...));
    }

    /**
     * Sem o aviso, a lista voltaria completa e a pessoa acharia que o filtro funcionou.
     */
    protected function failedValidation(Validator $validator): void
    {
        // O único erro é a ordem das datas.
        $isReversedPeriod = $validator->failed() === ['until' => ['AfterOrEqual' => ['from']]];

        $this->session()->flash('error', ($isReversedPeriod ? 'A data "Até" é antes da data "De".' : 'Busca ou filtro inválido.').' A lista mostra tudo.');

        parent::failedValidation($validator);
    }
}
