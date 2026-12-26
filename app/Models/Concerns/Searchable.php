<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
     * As colunas de outras tabelas, pelo nome da relação belongsTo.
     *
     * @param  bool  $hasNumber  Se vale a pena procurar também nas que só têm números.
     * @return array<string, list<string>>
     */
    protected function searchableRelations(bool $hasNumber): array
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
            $hasNumber = (bool) preg_match('/\d|^\PL+$/u', $word);

            $ownColumns = $columns ?? [...$this->searchableColumns(), ...$hasNumber ? $this->searchableNumbers() : []];
            $relations = $columns === null ? $this->searchableRelations($hasNumber) : [];

            $query->where(function (Builder $query) use ($word, $ownColumns, $relations) {
                $this->orWhereContains($query, $ownColumns, $word);

                foreach ($relations as $relation => $relatedColumns) {
                    $this->orWhereRelatedContains($query, $this->{$relation}(), $relatedColumns, $word);
                }
            });
        }
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @param  list<string>  $columns
     */
    private function orWhereContains(Builder $query, array $columns, string $word): void
    {
        foreach ($columns as $column) {
            $query->orWhereRaw("unaccent({$column}) ILIKE unaccent(?)", ['%'.$this->escapeWildcards($word).'%']);
        }
    }

    /**
     * Procura uma vez em cada registro da outra tabela. Um cliente com vários contratos não é lido de novo em cada um.
     *
     * @param  Builder<static>  $query
     * @param  BelongsTo<covariant Model, static>  $relation
     * @param  list<string>  $columns
     */
    private function orWhereRelatedContains(Builder $query, BelongsTo $relation, array $columns, string $word): void
    {
        $matches = $relation->getRelated()->newQuery()->select($relation->getOwnerKeyName());
        $this->orWhereContains($matches, $columns, $word);

        $query->orWhereIn($relation->getQualifiedForeignKeyName(), $matches);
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
