@props(['label' => 'De'])

{{-- Filtros "De" e "Até". O navegador avisa se o segundo for antes do primeiro. --}}
<div x-data="{ from: {{ Js::from(request('from')) }} }" class="contents">
    <x-toolbar.date name="from" :$label x-model="from" />
    <x-toolbar.date name="until" label="Até" ::min="from" />
</div>
