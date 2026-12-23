<?php

namespace App\Http\Requests;

use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StatisticsRequest extends FormRequest
{
    /**
     * Um ano inválido no endereço volta para o ano atual.
     */
    protected $redirectRoute = 'statistics.index';

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'year' => ['nullable', 'integer', Rule::in($this->years())],
        ];
    }

    public function year(): int
    {
        return (int) ($this->validated('year') ?? now()->year);
    }

    /**
     * Anos que têm viagem, mais o atual, do mais novo para o mais antigo.
     *
     * @return list<int>
     */
    public function years(): array
    {
        return once(fn () => Trip::query()
            ->selectRaw('distinct extract(year from departure_at)::int as year')
            ->pluck('year')
            ->push(now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all());
    }
}
