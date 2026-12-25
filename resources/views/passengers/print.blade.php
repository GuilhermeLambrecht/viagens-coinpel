<x-layouts.print :title="'Lista de embarque - '.$trip->nameWithDate()" :back-url="route('trips.passengers', ['trip' => $trip] + request()->query())">
    <h1 class="mt-5 text-xl font-medium">Lista de embarque: <x-trip-name :$trip /></h1>

    <dl class="mt-4 grid gap-x-8 gap-y-2 sm:grid-cols-2 print:grid-cols-2">
        <x-details.item label="Rota">{{ $trip->origin }} para {{ $trip->destination }}</x-details.item>
        <x-details.item label="Veículo">{{ $trip->vehicle->prefix }}, placa {{ $trip->vehicle->formattedPlate() }}</x-details.item>
        <x-details.item label="Saída">{{ $trip->departure_at->format('d/m/Y H:i') }}</x-details.item>
        <x-details.item label="Motorista">{{ $trip->driver->name }}</x-details.item>
        <x-details.item label="Chegada">{{ $trip->arrival_at->format('d/m/Y H:i') }}</x-details.item>
        <x-details.item label="Passageiros">{{ $contracts->count() }}</x-details.item>
    </dl>

    {{-- No celular, a tabela rola para o lado. No papel, o cabeçalho se repete em cada folha, e nenhuma linha fica dividida em duas. --}}
    <div class="mt-6 overflow-x-auto print:overflow-visible">
        <table class="w-full min-w-[720px] text-left print:min-w-0 print:text-xs">
            <thead>
                <tr class="border-b border-ink">
                    <th scope="col" class="w-8 py-2 font-medium"><span class="sr-only">Número</span></th>
                    <th scope="col" class="py-2 pr-3 font-medium">Nome</th>
                    <th scope="col" class="py-2 pr-3 font-medium">Nascimento</th>
                    <th scope="col" class="py-2 pr-3 font-medium">CPF</th>
                    <th scope="col" class="py-2 pr-3 font-medium">Telefone</th>
                    <th scope="col" class="py-2 pr-3 font-medium">Comprou</th>
                    <th scope="col" class="py-2 text-center font-medium">Embarcou</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($contracts as $contract)
                    <tr class="break-inside-avoid border-b border-line align-top">
                        <td class="py-2.5">{{ $loop->iteration }}</td>
                        <td class="py-2.5 pr-3 break-words">
                            {{ $contract->client->name }}
                            @if ($contract->client->isMinorOn($trip->departure_at))
                                <strong class="block font-medium">Menor de idade</strong>
                            @endif
                        </td>
                        <td class="py-2.5 pr-3">{{ $contract->client->formattedBirthDate() }}</td>
                        <td class="py-2.5 pr-3 whitespace-nowrap">{{ $contract->client->formattedCpf() }}</td>
                        <td class="py-2.5 pr-3 whitespace-nowrap">{{ $contract->client->formattedPhone() }}</td>
                        <td class="py-2.5 pr-3 break-words">{{ $contract->purchaseName() }}</td>
                        <td class="py-2.5"><span class="mx-auto block size-[18px] border border-ink"></span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($contracts->isEmpty())
        <p class="p-[30px] text-center">Nenhum passageiro nesta viagem.</p>
    @endif

    <p class="mt-6 text-xs">Situação em {{ now()->format('d/m/Y') }} às {{ now()->format('H:i') }}. Se houver outra venda ou um cancelamento, imprima de novo.</p>
</x-layouts.print>
