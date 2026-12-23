@props(['items'])

{{-- Os itens chegam do maior para o menor, então a primeira barra é a cheia. --}}
@if ($items->isEmpty())
    <p class="text-muted">Nenhuma viagem.</p>
@else
    <ol class="flex flex-col gap-4">
        @foreach ($items as $item)
            <li>
                <span class="flex justify-between gap-4">
                    <span class="min-w-0 truncate" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                    <span class="shrink-0">{{ $item['count'] }} {{ $item['count'] === 1 ? 'viagem' : 'viagens' }}</span>
                </span>
                <span class="mt-2 block h-2 rounded bg-line/50" aria-hidden="true">
                    <span class="block h-full rounded bg-primary" style="width: {{ round($item['count'] / $items->first()['count'] * 100, 2) }}%"></span>
                </span>
            </li>
        @endforeach
    </ol>
@endif
