<x-drawer.form title="Cliente" module="clients" :record="$client" :name="$client->name">
    <x-input name="name" label="Nome completo" :value="$client->name" maxlength="255" autocomplete="off" required autofocus />
    <x-input name="cpf" label="CPF" :value="$client->formattedCpf()" x-mask="999.999.999-99" inputmode="numeric" autocomplete="off" required />
    <x-input name="phone" label="Telefone" type="tel" :value="$client->formattedPhone()" x-mask="(99) 999999999" autocomplete="off" required />
    <x-input name="email" label="E-mail (opcional)" type="email" :value="$client->email" maxlength="255" autocomplete="off" />

    <div class="grid grid-cols-2 gap-5">
        <x-input name="city" label="Cidade" :value="$client->city" maxlength="255" autocomplete="off" required />
        <x-select name="state" label="Estado" :options="App\Enums\State::options()" :value="$client->state?->value" compact required />
    </div>
</x-drawer.form>
