{{-- A mesma página cadastra e edita. --}}
@php
    // Mantém a busca, os filtros e a página da lista ao salvar ou voltar.
    $query = request()->query();
    $listUrl = route('trips.index', $query);

    $lastDate = today()->addYears(5)->format('Y-m-d');

    // Em uma cópia, só falta escolher as datas.
    $isCopy = ! $trip->exists && $trip->name !== null;

    // De quantos dias a chegada é depois da saída, para sugerir a data dela.
    $days = $schedule->exists ? (int) $schedule->departure_at->startOfDay()->diffInDays($schedule->arrival_at->startOfDay()) : 0;
@endphp

<x-layouts.app :title="$trip->exists ? $trip->name : 'Nova viagem'" :bell="false">
    <x-slot:toolbar>
        <x-button variant="light" :href="$listUrl" class="w-28">Voltar</x-button>
    </x-slot:toolbar>

    <form
        method="POST"
        action="{{ $trip->exists ? route('trips.update', ['trip' => $trip] + $query) : route('trips.store') }}"
        class="flex flex-col lg:min-h-[calc(100vh-79px)]"
        x-data="tripForm({
            vehicle: {{ Js::from(request()->oldText('vehicle_id', $trip->vehicle_id)) }},
            driver: {{ Js::from(request()->oldText('driver_id', $trip->driver_id)) }},
            capacities: {{ Js::from($vehicles->pluck('capacity', 'id')) }},
            registrations: {{ Js::from($drivers->pluck('registration_number', 'id')) }},
            licenses: {{ Js::from($drivers->mapWithKeys(fn ($driver) => [$driver->id => $driver->licenseSummary()])) }},
            days: {{ $days }},
        })"
        @input="updateDuration()"
    >
        @csrf
        @if ($trip->exists)
            @method('PUT')
            <x-record-version :record="$trip" />
        @endif

        <h1 class="flex min-h-[67px] flex-wrap items-center justify-center gap-x-7 bg-line/20 px-4 py-2 text-2xl lg:mt-[19px] lg:text-[32px]">
            @if ($trip->exists)
                {{ $trip->origin }}
                <x-icon.chevron-right class="h-5 w-[13px] shrink-0" />
                <span class="sr-only">para</span>
                {{ $trip->destination }}
            @else
                Nova viagem
            @endif
        </h1>

        <div class="flex flex-col gap-[30px] px-4 pt-6 lg:px-[30px] lg:pt-[42px]">
            <section>
                <x-status-select name="status" label="Status da viagem" :value="$trip->status->value" :options="App\Enums\TripStatus::coloredOptions()" />

                <h2 class="mt-[19px] mb-5 text-xl leading-[23px]">Informações da viagem:</h2>

                <x-form-grid>
                    <div class="lg:col-span-2">
                        <x-input size="lg" name="name" label="Nome da viagem" :value="$trip->name" maxlength="255" autocomplete="off" required />
                    </div>
                    <x-select size="lg" name="rule" label="Regra" :options="App\Enums\TripRule::options()" :value="$trip->rule?->value" required />
                    <x-input size="lg" name="departure_date" label="Data" type="date" :value="$trip->departure_at?->format('Y-m-d')" min="2000-01-01" :max="$lastDate" required :autofocus="$isCopy" @input="suggestArrival($el)" />
                    <x-input size="lg" name="departure_time" label="Horário de Saída" type="time" :value="$schedule->departure_at?->format('H:i')" required />
                    <x-input size="lg" name="origin" label="Origem" :value="$trip->origin" maxlength="255" autocomplete="off" required />
                    <x-input size="lg" name="destination" label="Destino" :value="$trip->destination" maxlength="255" autocomplete="off" required />
                    <x-price-input size="lg" name="ticket_price" label="Valor da passagem avulsa" :value="$trip->formattedTicketPrice()" required />
                    <div class="relative">
                        <x-input size="lg" name="arrival_date" label="Data de chegada" type="date" :value="$trip->arrival_at?->format('Y-m-d')" min="2000-01-01" :max="$lastDate" required />
                        {{-- No computador, ocupa o espaço que já existe antes da próxima seção. --}}
                        <p x-show="duration" x-cloak x-text="`Duração: ${duration}`" aria-live="polite" class="mt-[7px] text-sm leading-4 text-muted lg:absolute lg:top-full"></p>
                    </div>
                    <x-input size="lg" name="arrival_time" label="Horário de chegada" type="time" :value="$schedule->arrival_at?->format('H:i')" required />
                </x-form-grid>
            </section>

            <section>
                <h2 class="mb-5 text-xl leading-[23px]">Dados do veículo:</h2>

                <x-form-grid>
                    <x-select
                        size="lg"
                        name="vehicle_id"
                        label="Veículo"
                        :options="$vehicles->mapWithKeys(fn ($vehicle) => [$vehicle->id => $vehicle->prefix.' - '.$vehicle->chassis])"
                        :value="$trip->vehicle_id"
                        :placeholder="$vehicles->isEmpty() ? 'Nenhum veículo cadastrado' : 'Selecione'"
                        required
                        @change="vehicle = $el.value"
                    />
                    <x-input size="lg" name="passengers" label="Número de passageiros" ::value="capacities[vehicle] ?? ''" disabled />
                </x-form-grid>
            </section>

            <section>
                <h2 class="mb-5 text-xl leading-[23px]">Motorista:</h2>

                <x-form-grid>
                    <div class="relative">
                        <x-select
                            size="lg"
                            name="driver_id"
                            label="Nome"
                            :options="$drivers->pluck('name', 'id')"
                            :value="$trip->driver_id"
                            :placeholder="$drivers->isEmpty() ? 'Nenhum motorista cadastrado' : 'Selecione'"
                            required
                            @change="driver = $el.value"
                        />
                        {{-- Como na duração, ocupa o espaço que já existe antes dos botões. --}}
                        <p x-show="licenses[driver]" x-cloak x-text="licenses[driver]" aria-live="polite" class="mt-[7px] text-sm leading-4 text-muted lg:absolute lg:top-full"></p>
                    </div>
                    <x-input size="lg" name="registration_number" label="Matrícula" ::value="registrations[driver] ?? ''" disabled />
                </x-form-grid>
            </section>
        </div>

        <div class="mt-auto flex flex-col gap-[15px] px-4 pt-10 pb-5 sm:flex-row sm:gap-5 lg:px-[30px]">
            <x-button type="submit" class="sm:w-[330px]" data-busy="Salvando…">{{ $trip->exists ? 'Salvar alterações' : 'Finalizar cadastro' }}</x-button>
            <x-button variant="outline" :href="$listUrl" class="sm:w-[330px]" data-discard>Cancelar</x-button>
        </div>

        <x-unsaved-changes />

        @error('confirmed')
            @php
                $isCanceling = old('status') === App\Enums\TripStatus::Canceled->value;
            @endphp

            <x-dialog id="confirm-change" :title="$isCanceling ? 'Cancelar viagem já vendida' : 'Mudar viagem já vendida'" x-init="$el.showModal()">
                {{ $message }} {{ $isCanceling ? 'Avise cada cliente. Os contratos não são cancelados junto.' : 'Se salvar, avise cada cliente sobre a mudança.' }}

                <x-slot:actions>
                    <x-button variant="outline" @click="$el.closest('dialog').close()" autofocus>{{ $isCanceling ? 'Voltar' : 'Cancelar' }}</x-button>
                    <x-button type="submit" name="confirmed" value="1" data-busy="Salvando…">{{ $isCanceling ? 'Cancelar viagem' : 'Salvar' }}</x-button>
                </x-slot:actions>
            </x-dialog>
        @enderror
    </form>
</x-layouts.app>
