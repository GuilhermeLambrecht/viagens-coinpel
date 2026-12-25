@props(['contract'])

{{-- Situação do contrato, com um aviso quando um pagamento passou do vencimento. --}}
{{ $contract->status->label() }}
@if ($contract->isLate())
    <x-tag>Atrasado</x-tag>
@endif
