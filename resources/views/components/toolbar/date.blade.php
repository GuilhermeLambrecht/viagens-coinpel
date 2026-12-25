@props(['name', 'label'])

{{-- Campo de data do "Filtrar". Lê o valor do endereço, como o filter. --}}
<label class="flex flex-col gap-[13px] text-sm leading-4 text-muted">
    {{ $label }}:
    <input
        type="date"
        name="{{ $name }}"
        value="{{ request($name) }}"
        {{ $attributes->class('h-[37px] w-full rounded-field border border-line bg-white px-[15px] text-ink outline-primary') }}
    >
</label>
