@props(['title', 'module', 'record', 'name', 'editable' => true, 'deletable' => true])

{{--
    Gaveta que cadastra e edita um registro. Recebe os campos, e salvar ou fechar volta para a mesma busca, filtros e página da lista.
    "module" é o começo do nome das rotas, como "clients" em "clients.update".
--}}
@php
    $query = request()->query();
    $listUrl = route("{$module}.index", $query);
    $recordUrl = fn (string $action) => route("{$module}.{$action}", [Str::singular($module) => $record] + $query);
@endphp

<x-drawer :$title :close-url="$listUrl">
    <x-slot:header-action>
        @if ($record->exists && $deletable)
            <x-drawer.delete :url="$recordUrl('destroy')" :$name :label="'Deletar '.Str::lower($title)" />
        @endif
    </x-slot:header-action>

    <form method="POST" action="{{ $record->exists ? $recordUrl('update') : route("{$module}.store") }}" class="flex min-h-0 flex-1 flex-col">
        @csrf
        @if ($record->exists)
            @method('PUT')
            <x-record-version :$record />
        @endif

        <x-drawer.body>{{ $slot }}</x-drawer.body>

        <x-drawer.footer>
            @if ($editable)
                <x-button type="submit" data-busy="Salvando…">{{ $record->exists ? 'Salvar alterações' : 'Finalizar cadastro' }}</x-button>
            @endif
            <x-button variant="outline" :href="$listUrl">{{ $editable ? 'Cancelar' : 'Voltar' }}</x-button>
        </x-drawer.footer>
    </form>
</x-drawer>
