@props(['trip'])

{{-- Nome da viagem, com um aviso quando ela foi cancelada. --}}
{{ $trip->name }}
@if ($trip->status === App\Enums\TripStatus::Canceled)
    <x-tag>Cancelada</x-tag>
@endif
