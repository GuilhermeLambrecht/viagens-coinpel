{{-- Campos do cliente, na gaveta dele e na de um contrato novo. --}}
<x-input name="name" label="Nome completo" :value="$client->name" maxlength="255" autocomplete="off" required :autofocus="$autofocus" />
<x-input name="birth_date" label="Data de nascimento" type="date" :value="$client->birth_date?->format('Y-m-d')" min="1900-01-02" :max="today()->format('Y-m-d')" required />
<x-input name="cpf" label="CPF" :value="$client->formattedCpf()" x-mask="999.999.999-99" inputmode="numeric" autocomplete="off" required />
<x-input name="phone" label="Telefone" type="tel" x-data="phoneInput" :value="$client->formattedPhone()" x-mask="(99) 999999999" autocomplete="off" required />
<x-input name="email" label="E-mail (opcional)" type="email" :value="$client->email" maxlength="255" autocomplete="off" />

<div class="grid grid-cols-2 gap-5">
    <x-input name="city" label="Cidade" :value="$client->city" maxlength="255" autocomplete="off" required />
    <x-select name="state" label="Estado" :options="App\Enums\State::options()" :value="$client->state?->value" compact required />
</div>
