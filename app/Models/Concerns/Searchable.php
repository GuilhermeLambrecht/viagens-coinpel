<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait Searchable
{
    /**
     * Colunas ou expressões SQL em que a busca procura.
     *
     * @return list<string>
     */
    abstract protected function searchableColumns(): array;

    /**
     * Busca por parte do texto, sem diferenciar maiúsculas nem acentos. Cada palavra pode estar em um lugar:
     * "ana martins" acha "Ana Paula Martins", e "maria chocofest" acha o contrato da Maria na ChocoFest.
     *
     * @param  Builder<static>  $query
     */
    public function scopeSearch(Builder $query, string $text): void
    {
        foreach (explode(' ', $text) as $word) {
            // Escapa os curingas do LIKE, para "_" e "%" serem buscados como texto.
            $term = '%'.addcslashes($word, '\\%_').'%';

            $query->where(function (Builder $query) use ($term) {
                foreach ($this->searchableColumns() as $column) {
                    $query->orWhereRaw("unaccent({$column}) ILIKE unaccent(?)", [$term]);
                }
            });
        }
    }
}
