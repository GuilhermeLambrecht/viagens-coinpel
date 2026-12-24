{{-- Depois da venda, só a situação muda, e o cancelamento é definitivo. --}}
@php
    $isCanceled = $contract->status === App\Enums\ContractStatus::Canceled;
    $statuses = $contract->exists ? App\Enums\ContractStatus::options() : App\Enums\ContractStatus::saleOptions();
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
            <x-details.item label="Valor">{{ $contract->formattedPrice() }}</x-details.item>
            <x-details.item label="Data da venda">{{ $contract->created_at->format('d/m/Y') }}</x-details.item>
        </dl>
    @else
        <x-select
            name="client_id"
            label="Cliente"
            :options="$clients->mapWithKeys(fn ($client) => [$client->id => $client->name.' - '.$client->formattedCpf()])"
            :placeholder="$clients->isEmpty() ? 'Nenhum cliente cadastrado' : 'Selecione'"
            required
            autofocus
        />
        @include('contracts.purchase')
    @endif

    <div x-data="{ status: {{ Js::from(old('status', $contract->status->value)) }} }">
        <x-select name="status" label="Situação" :options="$statuses" :value="$contract->status->value" :placeholder="false" :disabled="$isCanceled" required @change="status = $el.value" />
        @unless ($isCanceled)
            <p x-show="status === 'canceled'" x-cloak aria-live="polite" class="mt-[13px] text-sm leading-4 text-muted">O cancelamento é definitivo e libera o lugar na viagem.</p>
        @endunless
    </div>
</x-drawer.form>
