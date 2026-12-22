{{-- No celular o painel ocupa a largura do cabeçalho. No computador abre embaixo do sino. --}}
<div {{ $attributes->class('lg:relative') }} x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button
        type="button"
        class="relative block text-icon"
        aria-label="Viagens nas próximas 24 horas: {{ $trips->count() }}"
        aria-haspopup="true"
        :aria-expanded="open"
        @click="open = ! open"
    >
        <x-icon.bell class="size-[30px]" />

        @if ($trips->isNotEmpty())
            <span class="absolute top-0 right-0 size-2.5 rounded-full bg-danger"></span>
        @endif
    </button>

    <div x-show="open" x-cloak class="absolute inset-x-4 top-20 z-20 rounded-field bg-white p-4 shadow-card lg:inset-x-auto lg:top-[45px] lg:right-0 lg:w-[320px]">
        <h2 class="font-medium">Saem nas próximas 24 horas</h2>

        @if ($trips->isEmpty())
            <p class="mt-3 text-sm text-muted">Nenhuma viagem.</p>
        @else
            <ul class="mt-1 max-h-80 divide-y divide-line overflow-y-auto">
                @foreach ($trips as $trip)
                    <li>
                        <a href="{{ route('trips.edit', $trip) }}" class="block py-3 text-sm text-muted hover:text-ink">
                            <span class="flex justify-between gap-4">
                                <span class="min-w-0 truncate text-ink">{{ $trip->name }}</span>
                                <span class="shrink-0">{{ $trip->departure_at->isToday() ? 'Hoje' : 'Amanhã' }} às {{ $trip->departure_at->format('H:i') }}</span>
                            </span>
                            <span class="mt-1 block break-words">{{ $trip->origin }} para {{ $trip->destination }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
