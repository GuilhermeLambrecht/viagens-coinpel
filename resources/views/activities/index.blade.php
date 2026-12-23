<x-layouts.app title="Atividades">
    <x-slot:toolbar>
        <x-toolbar :action="route('activities.index')" search-label="Pesquisar atividade">
            <x-slot:filters>
                <x-toolbar.filter name="user" label="Quem" :options="$users" />
                <x-toolbar.filter name="action" label="O que fez" placeholder="Tudo" :options="App\Enums\ActivityAction::options()" />
                <x-toolbar.filter name="module" label="Onde" :options="App\Enums\ActivityModule::options()" />
                <x-toolbar.date name="from" label="De" />
                <x-toolbar.date name="until" label="Até" />
            </x-slot:filters>
        </x-toolbar>
    </x-slot:toolbar>

    <h1 class="sr-only">Atividades</h1>

    @if ($isFiltering)
        <p class="px-4 pb-4 text-sm text-muted lg:px-[30px]">
            {{ $activities->total() === 1 ? '1 atividade encontrada.' : "{$activities->total()} atividades encontradas." }}
            <a href="{{ route('activities.index') }}" class="text-primary hover:underline">Limpar busca e filtros</a>
        </p>
    @endif

    <x-table :actions="false">
        <x-slot:head>
            <x-table.heading class="w-[14%]">Quando</x-table.heading>
            <x-table.heading class="w-[15%]">Quem</x-table.heading>
            <x-table.heading class="w-[26%]">O que fez</x-table.heading>
            <x-table.heading>Detalhes</x-table.heading>
            <x-table.heading class="w-[12%]">IP</x-table.heading>
        </x-slot:head>

        @foreach ($activities as $activity)
            <x-table.row>
                <x-table.cell label="Quando">{{ $activity->created_at->format('d/m/Y H:i') }}</x-table.cell>
                <x-table.cell label="Quem">{{ $activity->user_name }}</x-table.cell>
                <x-table.cell label="O que fez"><span class="wrap-anywhere">{{ $activity->description }}</span></x-table.cell>
                <x-table.cell label="Detalhes"><span class="wrap-anywhere whitespace-pre-line">{{ $activity->details ?? '-' }}</span></x-table.cell>
                <x-table.cell label="IP"><span class="wrap-anywhere">{{ $activity->ip_address }}</span></x-table.cell>
            </x-table.row>
        @endforeach
    </x-table>

    @if ($activities->isEmpty())
        <p class="p-[30px] text-center text-muted">Nenhuma atividade encontrada.</p>
    @endif

    <x-pagination :paginator="$activities" />
</x-layouts.app>
