{{-- No celular o painel ocupa a largura do cabeçalho. No computador abre embaixo do sino. --}}
<x-dropdown {{ $attributes->class('lg:relative') }}>
    <x-slot:trigger>
        <button
            type="button"
            class="relative block text-icon"
            aria-label="Viagens nas próximas 24 horas: {{ $leaving->count() }}. Para concluir: {{ $toCompleteCount }}"
            x-bind="toggle"
        >
            <x-icon.bell class="size-[30px]" />

            @if ($leaving->isNotEmpty() || $toComplete->isNotEmpty())
                <span class="absolute top-0 right-0 size-2.5 rounded-full bg-danger"></span>
            @endif
        </button>
    </x-slot:trigger>

    <x-slot:panel class="absolute inset-x-4 top-20 z-20 max-h-96 overflow-y-auto rounded-field bg-white p-4 shadow-card lg:inset-x-auto lg:top-[45px] lg:right-0 lg:w-[320px]">
        <h2 class="font-medium">Saem nas próximas 24 horas</h2>

        @if ($leaving->isEmpty())
            <p class="mt-3 text-sm text-muted">Nenhuma viagem.</p>
        @else
            <ul class="mt-1 divide-y divide-line">
                @foreach ($leaving as $trip)
                    <x-upcoming-trips.item :$trip>{{ $trip->departure_at->isToday() ? 'Hoje' : 'Amanhã' }} às {{ $trip->departure_at->format('H:i') }}</x-upcoming-trips.item>
                @endforeach
            </ul>
        @endif

        @if ($toComplete->isNotEmpty())
            <h2 class="mt-4 font-medium">Já chegaram e falta concluir</h2>

            <ul class="mt-1 divide-y divide-line">
                @foreach ($toComplete as $trip)
                    <x-upcoming-trips.item :$trip>Chegou em {{ $trip->arrival_at->format('d/m') }}</x-upcoming-trips.item>
                @endforeach
            </ul>

            @if ($toCompleteCount > $toComplete->count())
                <a href="{{ route('trips.index', ['status' => App\Enums\TripStatus::InProgress, 'until' => today()->format('Y-m-d')]) }}" class="mt-2 block text-sm text-primary hover:underline">Ver todas na lista</a>
            @endif
        @endif
    </x-slot:panel>
</x-dropdown>
