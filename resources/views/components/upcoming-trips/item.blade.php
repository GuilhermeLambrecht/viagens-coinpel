@props(['trip'])

{{-- Uma viagem no painel do sino. Recebe quando ela sai ou chegou, e abre a página dela. --}}
<li>
    <a href="{{ route('trips.edit', $trip) }}" class="block py-3 text-sm text-muted hover:text-ink">
        <span class="flex justify-between gap-4">
            <span class="min-w-0 truncate text-ink">{{ $trip->name }}</span>
            <span class="shrink-0">{{ $slot }}</span>
        </span>
        <span class="mt-1 block break-words">{{ $trip->origin }} para {{ $trip->destination }}</span>
    </a>
</li>
