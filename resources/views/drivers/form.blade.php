{{-- A mesma gaveta cadastra e edita. --}}
@php
    // Mantém a busca, os filtros e a página da lista ao salvar ou fechar.
    $query = request()->query();
    $listUrl = route('drivers.index', $query);

    // No cadastro, a CNH começa em "Sim".
    $hasLicense = $driver->exists ? (string) (int) $driver->hasLicense() : '1';
@endphp

<x-drawer title="Motorista" :close-url="$listUrl">
    <x-slot:header-action>
        @if ($driver->exists)
            <x-drawer.delete :url="route('drivers.destroy', ['driver' => $driver] + $query)" :name="$driver->name" label="Deletar motorista" />
        @endif
    </x-slot:header-action>

    {{-- O formulário é longo, então os botões rolam junto com os campos. --}}
    <form
        method="POST"
        action="{{ $driver->exists ? route('drivers.update', ['driver' => $driver] + $query) : route('drivers.store') }}"
        enctype="multipart/form-data"
        class="min-h-0 flex-1 overflow-y-auto"
    >
        @csrf
        @if ($driver->exists)
            @method('PUT')
        @endif

        <x-drawer.body gap="gap-[30px]">
            <x-drawer.section id="personal" title="Dados pessoais">
                <x-input name="name" label="Nome completo" :value="$driver->name" maxlength="255" autocomplete="off" required autofocus />
                <x-input name="birth_date" label="Data de nascimento" type="date" :value="$driver->birth_date?->format('Y-m-d')" min="1900-01-02" :max="today()->subYears(18)->format('Y-m-d')" required />
                <x-input name="registration_number" label="Matrícula" :value="$driver->registration_number" maxlength="20" autocomplete="off" required />
                <x-input name="cpf" label="CPF" :value="$driver->formattedCpf()" x-mask="999.999.999-99" inputmode="numeric" autocomplete="off" required />
                <x-input name="rg" label="RG" :value="$driver->rg" maxlength="20" autocomplete="off" required />
            </x-drawer.section>

            <x-drawer.section id="address" title="Endereço" x-data="zipCode({{ Js::from(url('zip-codes')) }})">
                <div class="flex flex-col gap-[13px]">
                    <x-input name="zip_code" label="CEP" :value="$driver->zip_code" x-mask="99999999" inputmode="numeric" autocomplete="off" required ::aria-invalid="isInvalid" @input="search($el)" />
                    <p role="status" class="text-sm empty:hidden" :class="isInvalid ? 'text-error' : 'text-muted'" x-text="message"></p>
                </div>

                <x-input name="street" label="Logradouro" :value="$driver->street" maxlength="255" autocomplete="off" required />
                <x-input name="street_number" label="Número" :value="$driver->street_number" maxlength="10" autocomplete="off" required />

                <div class="grid grid-cols-2 gap-5">
                    <x-input name="city" label="Cidade" :value="$driver->city" maxlength="255" autocomplete="off" required />
                    <x-select name="state" label="Estado" :options="App\Enums\State::options()" :value="$driver->state?->value" compact required />
                </div>
            </x-drawer.section>

            <x-drawer.section id="contact" title="Contato">
                <x-input name="email" label="Email" type="email" :value="$driver->email" maxlength="255" autocomplete="off" required />
                <x-input name="phone" label="Telefone" type="tel" :value="$driver->formattedPhone()" x-mask="(99) 999999999" autocomplete="off" required />
            </x-drawer.section>

            <x-drawer.section id="license" title="CNH" x-data="{ hasLicense: {{ Js::from((string) old('has_license', $hasLicense)) }} }">
                {{-- O primeiro campo é estreito, então a mensagem de erro dele usa a largura da seção. --}}
                <div class="@container grid grid-cols-[109px_1fr] gap-[21px] [&>:first-child>p]:w-[100cqw]">
                    <x-select name="has_license" label="CNH" :options="['1' => 'Sim', '0' => 'Não']" :value="$hasLicense" :placeholder="false" compact @change="hasLicense = $el.value" />
                    <x-select name="license_category" label="Categoria" :options="App\Enums\LicenseCategory::options()" :value="$driver->license_category?->value" compact required ::disabled="hasLicense === '0'" />
                </div>

                <div class="grid grid-cols-2 gap-5">
                    <x-input name="license_number" label="Número da CNH" :value="$driver->license_number" x-mask="99999999999" inputmode="numeric" autocomplete="off" required ::disabled="hasLicense === '0'" />
                    <x-input name="license_expiry" label="Validade" :value="$driver->license_expires_at?->format('m/y')" x-mask:dynamic="$input.length > 5 ? '99/9999' : '99/99'" placeholder="MM/AA" inputmode="numeric" autocomplete="off" required ::disabled="hasLicense === '0'" />
                </div>
            </x-drawer.section>

            <x-drawer.section id="photo" title="Foto de perfil" class="gap-4!">
                <label x-data="photoPicker" class="relative flex cursor-pointer flex-col items-center gap-4 self-center rounded-field outline-offset-4 outline-primary has-focus-visible:outline-2">
                    <span class="relative size-[137px] overflow-hidden rounded-full bg-line">
                        @if ($driver->photo_path)
                            <img src="{{ $driver->photoUrl() }}" alt="" class="size-full object-cover blur-[3px]">
                        @endif
                        <span class="absolute inset-0 flex items-center justify-center bg-[#5b5b5b]/40 text-white"><x-icon.camera class="size-9" /></span>
                        <img x-show="preview" x-cloak :src="preview" alt="Foto escolhida" class="absolute inset-0 size-full object-cover">
                    </span>

                    <span class="text-sm leading-4 font-medium text-primary underline">Escolher foto</span>

                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only" @error('photo') aria-invalid="true" @enderror aria-describedby="photo-error" @change="choose($el)">
                    <span id="photo-error" role="alert" class="text-sm text-error empty:hidden" x-text="error">{{ $errors->first('photo') }}</span>
                </label>

                @if (session()->hasOldInput() && ! $errors->has('photo'))
                    <p class="text-center text-sm text-muted">Se tinha escolhido uma foto, escolha de novo.</p>
                @endif
            </x-drawer.section>
        </x-drawer.body>

        <x-drawer.footer>
            <x-button type="submit" data-busy="Salvando…">{{ $driver->exists ? 'Salvar alterações' : 'Finalizar cadastro' }}</x-button>
            <x-button variant="outline" :href="$listUrl">Cancelar</x-button>
        </x-drawer.footer>
    </form>
</x-drawer>
