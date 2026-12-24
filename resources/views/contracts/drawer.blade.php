{{-- A mesma gaveta cadastra e edita. Depois da venda, só a situação muda, e o cancelamento é definitivo. --}}
@php
    // Mantém a busca, os filtros e a página da lista ao salvar ou fechar.
    $query = request()->query();
    $listUrl = route('contracts.index', $query);

    $isCanceled = $contract->status === App\Enums\ContractStatus::Canceled;
    $statuses = $contract->exists ? App\Enums\ContractStatus::options() : App\Enums\ContractStatus::saleOptions();
@endphp

<x-drawer title="Contrato" :close-url="$listUrl">
    <x-slot:header-action>
        @if ($contract->exists)
            <x-drawer.delete :url="route('contracts.destroy', ['contract' => $contract] + $query)" :name="$contract->description()" label="Deletar contrato" />
        @endif
    </x-slot:header-action>

    <form method="POST" action="{{ $contract->exists ? route('contracts.update', ['contract' => $contract] + $query) : route('contracts.store') }}" class="flex min-h-0 flex-1 flex-col">
        @csrf
        @if ($contract->exists)
            @method('PUT')
        @endif

        <x-drawer.body>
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
        </x-drawer.body>

        <x-drawer.footer>
            @if ($isCanceled)
                <x-button variant="outline" :href="$listUrl">Voltar</x-button>
            @else
                <x-button type="submit">{{ $contract->exists ? 'Salvar alterações' : 'Finalizar cadastro' }}</x-button>
                <x-button variant="outline" :href="$listUrl">Cancelar</x-button>
            @endif
        </x-drawer.footer>
    </form>
</x-drawer>
