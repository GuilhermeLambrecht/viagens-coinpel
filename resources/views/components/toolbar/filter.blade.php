@props(['name', 'label', 'options', 'placeholder' => 'Todos'])

{{-- Campo do "Filtrar". Lê o valor do endereço e ignora os erros do formulário da gaveta, que pode ter um campo de mesmo nome. --}}
<label class="flex flex-col gap-[13px] text-sm leading-4 text-muted">
    {{ $label }}:

    <span class="relative">
        <select name="{{ $name }}" class="field h-[37px] appearance-none pr-16 pl-[15px] text-ink">
            <option value="">{{ $placeholder }}</option>
            @foreach ($options as $value => $text)
                <option value="{{ $value }}" @selected(request($name) === (string) $value)>{{ $text }}</option>
            @endforeach
        </select>

        <x-icon.chevron-down class="pointer-events-none absolute top-1/2 right-[28px] h-[11px] w-[30px] -translate-y-1/2 text-line" />
    </span>
</label>
