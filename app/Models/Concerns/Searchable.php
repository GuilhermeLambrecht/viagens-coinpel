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
     * Busca por parte do texto, sem diferenciar maiúsculas nem acentos.
     *
     * @param  Builder<static>  $query
     */
    public function scopeSearch(Builder $query, string $text): void
    {
        // Escapa os curingas do LIKE, para "_" e "%" serem buscados como texto.
        $term = '%'.addcslashes($text, '\\%_').'%';

        $query->where(function (Builder $query) use ($term) {
            foreach ($this->searchableColumns() as $column) {
                $query->orWhereRaw("unaccent({$column}) ILIKE unaccent(?)", [$term]);
            }
        });
    }
}
