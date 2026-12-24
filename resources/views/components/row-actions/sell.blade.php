@props(['url'])

{{-- Item "Vender passagem" do menu "...". Abre a venda com o registro da linha já escolhido. --}}
<x-floating-item :href="$url">
    <x-slot:icon><x-icon.ticket stroke-width="1.2" class="h-[15px] w-[22px]" /></x-slot:icon>
    Vender passagem
</x-floating-item>
