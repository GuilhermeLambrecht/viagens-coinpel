@php
    // Mantém a busca, os filtros e a página da lista ao fechar ou editar.
    $query = request()->query();
    $editUrl = route('drivers.edit', ['driver' => $driver] + $query);
@endphp

<x-drawer title="Motorista" :close-url="route('drivers.index', $query)">
    <x-slot:header-action>
        <x-drawer.delete :url="route('drivers.destroy', ['driver' => $driver] + $query)" :name="$driver->name" label="Deletar motorista" />
    </x-slot:header-action>

    <x-drawer.body gap="gap-[27px]">
        <section class="mb-1.5">
            <h3 class="leading-[19px] font-medium">Foto de perfil</h3>

            {{-- A foto é enviada assim que é escolhida, então não há o que perder ao fechar a gaveta. --}}
            <form method="POST" action="{{ route('drivers.photo.update', ['driver' => $driver] + $query) }}" enctype="multipart/form-data" class="mt-3 flex justify-center" @input.stop>
                @csrf
                @method('PUT')

                <label x-data="photoPicker" class="relative flex cursor-pointer flex-col items-center gap-[18px] rounded-field outline-offset-4 outline-primary has-focus-visible:outline-2">
                    <x-avatar :name="$driver->name" :src="$driver->photoUrl()" text-size="text-5xl" class="size-[137px]" />

                    <span class="text-sm leading-4 font-medium text-primary underline">Atualizar foto</span>

                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only" aria-describedby="photo-error" @change="choose($el) && $el.form.submit()">
                    <span id="photo-error" role="alert" class="text-sm text-danger empty:hidden" x-text="error">{{ $errors->first('photo') }}</span>
                </label>
            </form>
        </section>

        <x-details title="Dados pessoais" :edit-url="$editUrl.'#personal'">
            <x-details.item label="Nome">{{ $driver->name }}</x-details.item>
            <x-details.item label="Data de nascimento">{{ $driver->birth_date->format('d/m/Y') }}</x-details.item>
            <x-details.item label="CPF">{{ $driver->formattedCpf() }}</x-details.item>
            <x-details.item label="RG">{{ $driver->rg }}</x-details.item>
        </x-details>

        <x-details title="Endereço" :edit-url="$editUrl.'#address'">
            <x-details.item label="CEP">{{ $driver->zip_code }}</x-details.item>
            <x-details.item label="Endereço">{{ $driver->street }}</x-details.item>
            <x-details.item label="Número">{{ $driver->street_number }}</x-details.item>
            <x-details.item label="Cidade/Estado">{{ $driver->city }}/{{ $driver->state->value }}</x-details.item>
        </x-details>

        <x-details title="Contato" :edit-url="$editUrl.'#contact'">
            <x-details.item label="Email">{{ $driver->email }}</x-details.item>
            <x-details.item label="Telefone">{{ $driver->formattedPhone() }}</x-details.item>
        </x-details>
    </x-drawer.body>
</x-drawer>
