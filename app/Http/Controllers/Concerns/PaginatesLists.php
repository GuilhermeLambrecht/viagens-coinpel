<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

trait PaginatesLists
{
    /**
     * Os links das páginas apontam sempre para a lista, mesmo com a gaveta aberta, e mantêm a busca e os filtros.
     *
     * @param  Builder<*>  $query
     */
    private function paginate(Builder $query, string $listRoute, int $perPage = 10): LengthAwarePaginator
    {
        $page = $query->paginate($perPage);

        // Se a página pedida não existe mais, mostra a última.
        if ($page->currentPage() > $page->lastPage()) {
            $page = $query->paginate($perPage, page: $page->lastPage());
        }

        return $page->withPath(route($listRoute))->withQueryString();
    }
}
