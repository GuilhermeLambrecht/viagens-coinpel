@props(['title', 'module', 'record', 'name', 'editable' => true, 'deletable' => true, 'long' => false, 'listUrl' => null, 'storeUrl' => null])

{{--
    Gaveta que cadastra e edita um registro. Recebe os campos, e salvar ou fechar volta para o listUrl().
    "module" é o começo do nome das rotas, como "clients" em "clients.update". Com "long", os botões rolam junto com os campos.
    Um registro que fica dentro de outro, como o custo de uma viagem, diz os endereços em que o outro aparece: "list-url" e "store-url".
--}}
@php
    $query = request()->query();
    $listUrl ??= request()->listUrl($module);
    $storeUrl ??= route("{$module}.store");
    $recordUrl = fn (string $action) => route("{$module}.{$action}", [Str::singular(Str::afterLast($module, '.')) => $record] + $query);
@endphp

<x-drawer :$title :close-url="$listUrl">
    <x-slot:header-action>
        @if ($record->exists && $deletable)
            <x-drawer.delete :url="$recordUrl('destroy')" :$name :label="'Deletar '.Str::lower($title)" />
        @endif
    </x-slot:header-action>

    <form method="POST" action="{{ $record->exists ? $recordUrl('update') : $storeUrl }}" {{ $attributes->class(['min-h-0 flex-1', 'overflow-y-auto' => $long, 'flex flex-col' => ! $long]) }}>
        @csrf
        @if ($record->exists)
            @method('PUT')
            <x-record-version :$record />
        @endif

        <x-drawer.body :gap="$long ? 'gap-[30px]' : 'gap-5'">{{ $slot }}</x-drawer.body>

        <x-drawer.footer>
            @if ($editable)
                <x-button type="submit" data-busy="Salvando…">{{ $record->exists ? 'Salvar alterações' : 'Finalizar cadastro' }}</x-button>
            @endif
            <x-button variant="outline" :href="$listUrl" data-discard>{{ $editable ? 'Cancelar' : 'Voltar' }}</x-button>
        </x-drawer.footer>

        <x-unsaved-changes />
    </form>
</x-drawer>
