<x-drawer.form
    title="Custo"
    module="trips.costs"
    :record="$cost"
    :name="$cost->exists ? $cost->summary() : null"
    :list-url="route('trips.costs.index', ['trip' => $trip] + $query)"
    :store-url="route('trips.costs.store', ['trip' => $trip] + $query)"
>
    <x-select name="type" label="Tipo" :options="App\Enums\CostType::options()" :value="$cost->type?->value" required autofocus />
    <x-input name="description" label="Descrição" :value="$cost->description" placeholder="Opcional, menos em Outros" maxlength="255" autocomplete="off" />
    <x-price-input name="amount" label="Valor" :value="$cost->formattedAmount()" required />
</x-drawer.form>
