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
     * As que só têm números e pontuação, como o CPF. Procurar um nome nelas seria só mais demora.
     *
     * @return list<string>
     */
    protected function searchableNumbers(): array
    {
        return [];
    }

    /**
     * Busca por parte do texto, sem diferenciar maiúsculas nem acentos. Cada palavra pode estar em um lugar:
     * "ana martins" acha "Ana Paula Martins", e "maria chocofest" acha o contrato da Maria na ChocoFest.
     *
     * @param  Builder<static>  $query
     * @param  list<string>|null  $columns  Para procurar só em algumas colunas.
     */
    public function scopeSearch(Builder $query, string $text, ?array $columns = null): void
    {
        foreach (explode(' ', $text) as $word) {
            // Em "98449 - 2078", o hífen é uma palavra sozinha.
            $numbers = preg_match('/\d|^\PL+$/u', $word) ? $this->searchableNumbers() : [];

            $query->where(function (Builder $query) use ($word, $columns, $numbers) {
                foreach ($columns ?? [...$this->searchableColumns(), ...$numbers] as $column) {
                    $query->orWhereRaw("unaccent({$column}) ILIKE unaccent(?)", ['%'.$this->escapeWildcards($word).'%']);
                }
            });
        }
    }

    /**
     * Primeiro os que começam com o texto.
     *
     * @param  Builder<static>  $query
     */
    public function scopeStartingWithFirst(Builder $query, string $column, string $text): void
    {
        $query->orderByRaw("unaccent({$column}) ILIKE unaccent(?) desc", [$this->escapeWildcards($text).'%']);
    }

    /**
     * Para "_" e "%", que são curingas do LIKE, serem buscados como texto.
     */
    private function escapeWildcards(string $text): string
    {
        return addcslashes($text, '\\%_');
    }
}
