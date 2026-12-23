@props(['head', 'actions' => true])

{{-- No computador é uma tabela. No celular cada linha vira um cartão, e cada célula mostra o próprio rótulo. --}}
<table class="block w-full lg:table">
    <thead class="hidden lg:table-header-group">
        <tr class="h-[62px] border-b border-line">
            {{ $head }}
            @if ($actions)
                <th scope="col" class="w-[60px] xl:w-[100px]"><span class="sr-only">Ações</span></th>
            @endif
        </tr>
    </thead>
    <tbody class="block px-4 lg:table-row-group">
        {{ $slot }}
    </tbody>
</table>
