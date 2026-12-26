@props(['trip'])

{{-- De onde e para onde vai a viagem, quando ela sai e em qual veículo. Fica embaixo do título das telas de uma viagem só. --}}
<p class="text-center text-muted">
    {{ $trip->origin }} para {{ $trip->destination }}, saída em {{ $trip->departure_at->format('d/m/Y') }} às {{ $trip->departure_at->format('H:i') }}, veículo {{ $trip->vehicle->prefix }}
</p>
