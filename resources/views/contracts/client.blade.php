{{--
    Quem vai viajar: alguém já cadastrado, achado pelo nome ou CPF, ou um cliente novo, cadastrado junto com a venda.
    A parte que não está em uso fica desativada, então os campos dela não são enviados.
--}}
@php
    $picker = [
        'url' => route('clients.search'),
        'client' => $client?->toOption(),
        'text' => old('client_search'),
        'isNew' => (bool) old('new_client'),
    ];
@endphp

<div x-data="clientPicker({{ Js::from($picker) }})">
    <fieldset x-show="! isNew" :disabled="isNew" class="relative flex min-w-0 flex-col gap-[13px] text-sm leading-4">
        <x-field name="client_id" label="Cliente">
            <div class="relative">
                <input
                    id="client_id"
                    name="client_search"
                    type="text"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-controls="client-options"
                    :aria-expanded="isOpen"
                    :aria-activedescendant="isOpen && `client-option-${active}`"
                    placeholder="Digite o nome ou o CPF"
                    autocomplete="off"
                    maxlength="255"
                    required
                    @if (! $client) autofocus @endif
                    @error('client_id') aria-invalid="true" aria-describedby="client_id-error" @enderror
                    class="h-[37px] w-full rounded-field border border-line bg-white px-[15px] outline-primary placeholder:text-placeholder aria-invalid:border-danger"
                    x-ref="search"
                    x-model="text"
                    @input="clear()"
                    @input.debounce.250ms="search()"
                    @focus="search()"
                    @blur="close()"
                    @keydown.down.prevent="move(1)"
                    @keydown.up.prevent="move(-1)"
                    @keydown.enter="chooseOnEnter($event)"
                    @keydown.escape="closeOnEscape($event)"
                >
                <input type="hidden" name="client_id" :value="client?.id">

                <ul id="client-options" role="listbox" aria-label="Clientes encontrados" x-show="isOpen" x-cloak class="absolute inset-x-0 top-full z-10 mt-1 rounded-field border border-line bg-white py-1 shadow-card">
                    <template x-for="(option, index) in options" :key="option.id">
                        {{-- O mousedown tiraria o foco do campo, e a lista fecharia antes do clique. --}}
                        <li
                            :id="`client-option-${index}`"
                            role="option"
                            :aria-selected="index === active"
                            :class="index === active && 'bg-line/20'"
                            class="cursor-pointer px-[15px] py-2"
                            @mousemove="active = index"
                            @mousedown.prevent
                            @click="choose(option)"
                        >
                            <span class="block truncate" x-text="option.name"></span>
                            <span class="text-muted" x-text="option.cpf"></span>
                        </li>
                    </template>
                </ul>
            </div>
        </x-field>

        <p x-show="client" x-cloak x-text="`CPF: ${client?.cpf}`" class="text-muted"></p>
        <p x-show="message" x-text="message" aria-live="polite" class="text-muted"></p>
        {{-- Ao lado do rótulo, a lista não cobre o botão. --}}
        <button type="button" @click="startNew()" class="absolute top-0 right-0 text-primary hover:underline">Cadastrar cliente novo</button>
    </fieldset>

    <fieldset aria-labelledby="new-client-title" x-show="isNew" x-cloak :disabled="! isNew" class="flex min-w-0 flex-col gap-5">
        <input type="hidden" name="new_client" value="1">

        <div class="flex items-center justify-between gap-5 leading-[19px]">
            <h3 id="new-client-title" class="font-medium">Cliente novo</h3>
            <button type="button" @click="backToSearch()" class="text-sm text-primary hover:underline">Já tem cadastro</button>
        </div>

        @include('clients.fields', ['client' => new App\Models\Client, 'autofocus' => false])
    </fieldset>
</div>
