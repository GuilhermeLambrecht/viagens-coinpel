@props(['contract'])

{{-- Situação do contrato, com um aviso quando um pagamento passou do vencimento ou quando há dinheiro a devolver. --}}
<span class="inline-flex flex-wrap items-center gap-x-2.5 gap-y-1">
    {{ $contract->status->label() }}
    @if ($contract->isLate())
        <x-tag :spaced="false">Atrasado</x-tag>
    @elseif ($contract->isToRefund())
        <x-tag :spaced="false">A reembolsar</x-tag>
    @elseif ($contract->refund)
        <x-tag :spaced="false" :alert="false">Reembolsado</x-tag>
    @endif
</span>
