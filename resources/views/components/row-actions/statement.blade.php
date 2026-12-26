@props(['url'])

{{-- Item "Ver comprovante" do menu "...". Abre a página para imprimir. --}}
<x-floating-item :href="$url">
    <x-slot:icon><x-icon.contract class="size-[18px]" /></x-slot:icon>
    Ver comprovante
</x-floating-item>
