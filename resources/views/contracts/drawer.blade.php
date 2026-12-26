{{-- Depois da venda, só dá para receber os pagamentos ou cancelar, e o cancelamento é definitivo. --}}
@php
    $isCanceled = $contract->status === App\Enums\ContractStatus::Canceled;
@endphp

<x-drawer.form title="Contrato" module="contracts" :record="$contract" :name="$contract->exists ? $contract->description() : null" :editable="! $isCanceled">
    @if ($isCanceled)
        <p class="text-sm leading-4 text-muted">Este contrato foi cancelado e não pode ser reaberto. Se o cliente mudar de ideia, faça uma nova venda.</p>
    @endif

    @if ($contract->exists)
        <dl class="mb-2.5 flex flex-col gap-[15px] text-sm leading-4 text-muted">
            <x-details.item label="Cliente">{{ $contract->client->name }}</x-details.item>
            <x-details.item label="Viagem"><x-trip-name :trip="$contract->trip" /></x-details.item>
            <x-details.item label="Saída">{{ $contract->trip->departure_at->format('d/m/Y H:i') }}</x-details.item>
            <x-details.item label="Comprou">{{ $contract->purchaseName() }}</x-details.item>
            @if ($contract->package)
                <x-details.item label="Inclui">{{ $contract->package->items->map->label()->join(', ') }}</x-details.item>
            @endif
            <x-details.item label="Valor">
                {{ $contract->formattedPrice() }}@if ($contract->discount > 0), com {{ $contract->formattedDiscount() }} de desconto @endif
            </x-details.item>
            <x-details.item label="Data da venda">{{ $contract->created_at->format('d/m/Y') }}</x-details.item>
            <x-details.item label="Vendido por">{{ $contract->sellerName() }}</x-details.item>
        </dl>
        <a href="{{ route('contracts.statement', ['contract' => $contract] + request()->query()) }}" class="-mt-[15px] mb-2.5 self-start text-sm leading-4 text-primary hover:underline">Ver comprovante</a>

        @include('payments.list')
        @include('refunds.summary')

        @if ($isCanceled)
            <x-select name="status" label="Situação" :options="$contract->status->nextOptions()" :value="$contract->status->value" :placeholder="false" disabled />
        @else
            @include('contracts.cancellation')
        @endif
    @else
        @include('contracts.client')
        @include('contracts.purchase')
    @endif
</x-drawer.form>
