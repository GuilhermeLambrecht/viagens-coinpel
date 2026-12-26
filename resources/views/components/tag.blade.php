@props(['alert' => true, 'spaced' => true])

{{-- Etiqueta ao lado de um nome. A de alerta pede atenção, e a outra só informa. --}}
<span @class(['whitespace-nowrap rounded-field px-1.5 py-0.5 text-xs text-ink', 'ml-1.5' => $spaced, 'bg-danger/15' => $alert, 'bg-line/50' => ! $alert])>{{ $slot }}</span>
