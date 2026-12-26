@php
    $total = $statuses->sum();
@endphp

<x-layouts.app title="Estatísticas">
    <x-slot:toolbar>
        <form method="GET" action="{{ route('statistics.index') }}" class="flex items-center gap-[15px]">
            <label for="year" class="text-muted">Ano:</label>

            <div class="relative">
                <select id="year" name="year" class="h-[38px] w-28 appearance-none rounded-field bg-white pr-9 pl-3.5 text-ink shadow-button outline-primary">
                    @foreach ($years as $option)
                        <option value="{{ $option }}" @selected($option === $year)>{{ $option }}</option>
                    @endforeach
                </select>

                <x-icon.chevron-down-small class="pointer-events-none absolute top-1/2 right-3.5 h-2 w-[13px] -translate-y-1/2 text-icon" />
            </div>

            <x-button type="submit" class="font-medium">Aplicar</x-button>
        </form>
    </x-slot:toolbar>

    <h1 class="sr-only">Estatísticas</h1>

    <div class="flex flex-col gap-5 p-4 lg:pt-[19px] lg:pr-8 lg:pl-[22px]">
        <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-5">
            <x-statistics.card label="Viagens em {{ $year }}" :value="$total" />

            @foreach ([App\Enums\TripStatus::Completed, App\Enums\TripStatus::InProgress, App\Enums\TripStatus::Canceled] as $status)
                <x-statistics.card :label="$status->pluralLabel()" :value="$statuses[$status->value]" :percentage="$percentages[$status->value]" :color="$status->color()" />
            @endforeach

            <x-statistics.balance :$balance />
        </dl>

        <x-statistics.panel title="Viagens por mês">
            <ol class="flex">
                @foreach ($months as $month => $count)
                    @php
                        $date = today()->setDate($year, $month, 1);
                    @endphp

                    <li class="min-w-0 flex-1 text-center">
                        <span class="sr-only">{{ Str::ucfirst($date->translatedFormat('F')) }}: {{ $count }}</span>

                        <span aria-hidden="true">
                            {{-- A barra mais alta deixa livre o espaço do número. --}}
                            <span class="flex h-48 flex-col items-center justify-end border-b border-line px-0.5">
                                <span @class(['mb-1.5 leading-4', 'text-placeholder' => $count === 0])>{{ $count }}</span>
                                <span class="w-full max-w-8 shrink-0 rounded-t bg-primary" style="height: {{ round($count / max($months->max(), 1) * 85, 2) }}%"></span>
                            </span>
                            {{-- No celular cabe só a primeira letra do mês. --}}
                            <span class="mt-2 block text-sm text-muted">
                                <span class="sm:hidden">{{ Str::upper(Str::substr($date->translatedFormat('M'), 0, 1)) }}</span>
                                <span class="hidden sm:inline">{{ Str::ucfirst($date->translatedFormat('M')) }}</span>
                            </span>
                        </span>
                    </li>
                @endforeach
            </ol>
        </x-statistics.panel>

        <x-statistics.panel title="Lucro por mês" note="No mês em que a viagem sai, com o dinheiro das canceladas">
            <div class="overflow-x-auto">
                <table class="w-full text-right text-xs whitespace-nowrap sm:text-base">
                    <thead>
                        <tr class="border-b border-line text-strong">
                            <th scope="col" class="pb-2 text-left font-normal">Mês</th>
                            <th scope="col" class="pb-2 pl-2 font-normal">Recebido</th>
                            <th scope="col" class="pb-2 pl-2 font-normal">Custos</th>
                            <th scope="col" class="pb-2 pl-2 font-normal">Lucro</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($monthlyBalances as $month => $monthly)
                            @php
                                $date = today()->setDate($year, $month, 1);
                            @endphp

                            <tr @class(['border-b border-line last:border-0', 'text-placeholder' => $monthly->isEmpty()])>
                                <th scope="row" class="py-2 text-left font-normal">
                                    {{-- No celular o nome abreviado deixa lugar para os valores. --}}
                                    <span class="sm:hidden">{{ Str::ucfirst($date->translatedFormat('M')) }}</span>
                                    <span class="hidden sm:inline">{{ Str::ucfirst($date->translatedFormat('F')) }}</span>
                                </th>
                                <td class="pl-2">{{ $monthly->received() }}</td>
                                <td class="pl-2">{{ $monthly->costs() }}</td>
                                <td @class(['pl-2', 'text-error' => $monthly->isLoss()])>{{ $monthly->profit() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-statistics.panel>

        <div class="grid gap-5 lg:grid-cols-2">
            <x-statistics.panel title="Veículos mais usados">
                <x-statistics.ranking :items="$vehicles->map(fn ($vehicle) => ['label' => $vehicle->prefix.' - '.$vehicle->type->shortLabel(), 'count' => $vehicle->trips_count])" />
            </x-statistics.panel>

            <x-statistics.panel title="Motoristas com mais viagens">
                <x-statistics.ranking :items="$drivers->map(fn ($driver) => ['label' => $driver->name, 'count' => $driver->trips_count])" />
            </x-statistics.panel>
        </div>
    </div>
</x-layouts.app>
