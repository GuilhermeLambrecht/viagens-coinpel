@php
    $trip = $contract->trip;
    $payments = $statement->payments();
@endphp

<x-layouts.print :title="'Comprovante - '.$contract->client->name.' - '.$trip->nameWithDate()" :back-url="request()->listUrl('contracts')">
    <h1 class="mt-5 text-xl font-medium">Comprovante de compra</h1>

    @if ($contract->isCalledOff())
        <p class="mt-4 rounded-field border border-ink px-3 py-2 font-medium">
            {{ $contract->status === App\Enums\ContractStatus::Canceled ? 'Contrato cancelado.' : 'Viagem cancelada pela agência.' }}
        </p>
    @endif

    <dl class="mt-4 grid gap-x-8 gap-y-2 sm:grid-cols-2 print:grid-cols-2">
        <x-details.item label="Cliente">{{ $contract->client->name }}</x-details.item>
        <x-details.item label="CPF">{{ $contract->client->formattedCpf() }}</x-details.item>
        <x-details.item label="Viagem">{{ $trip->name }}</x-details.item>
        <x-details.item label="Rota">{{ $trip->origin }} para {{ $trip->destination }}</x-details.item>
        <x-details.item label="Saída">{{ $trip->departure_at->format('d/m/Y H:i') }}</x-details.item>
        <x-details.item label="Chegada">{{ $trip->arrival_at->format('d/m/Y H:i') }}</x-details.item>
        <x-details.item label="Veículo">{{ $trip->vehicle->prefix }}, placa {{ $trip->vehicle->formattedPlate() }}</x-details.item>
        <x-details.item label="Comprou">{{ $contract->purchaseName() }}</x-details.item>
        <x-details.item label="Data da venda">{{ $contract->created_at->format('d/m/Y') }}</x-details.item>
        <x-details.item label="Vendido por">{{ $contract->sellerName() }}</x-details.item>
        @if ($contract->package)
            <x-details.item label="Inclui">{{ $contract->package->items->map->label()->join(', ') }}</x-details.item>
        @endif
    </dl>

    @if ($payments->isNotEmpty())
        <h2 class="mt-6 text-base font-medium">Pagamentos</h2>

        <table class="mt-2 w-full text-left">
            <thead>
                <tr class="border-b border-ink">
                    <th scope="col" class="py-2 pr-3 font-medium">Vencimento</th>
                    <th scope="col" class="py-2 pr-3 font-medium">Situação</th>
                    <th scope="col" class="py-2 text-right font-medium">Valor</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payments as $payment)
                    <tr class="break-inside-avoid border-b border-line align-top">
                        <td class="py-2.5 pr-3">{{ $payment->due_date->format('d/m/Y') }}</td>
                        <td class="py-2.5 pr-3">
                            @if ($payment->isReceived())
                                Pago em {{ $payment->received_at->format('d/m/Y') }}@if ($payment->method), {{ $payment->method->label() }} @endif
                            @else
                                {{ $payment->isLate() ? 'Atrasado' : 'A pagar' }}
                            @endif
                        </td>
                        <td class="py-2.5 text-right whitespace-nowrap">{{ $payment->formattedAmount() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <dl class="mt-6 ml-auto flex max-w-[340px] break-inside-avoid flex-col gap-2">
        @foreach ($statement->lines() as $label => $value)
            <div @class(['flex justify-between gap-4', 'border-t border-ink pt-2 font-medium' => $loop->last])>
                <dt>{{ $label }}</dt>
                <dd class="whitespace-nowrap">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <p class="mt-6 text-xs">Emitido em {{ now()->format('d/m/Y') }} às {{ now()->format('H:i') }}. Não é documento fiscal.</p>
</x-layouts.print>
