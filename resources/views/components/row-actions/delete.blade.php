@props(['url', 'name'])

{{-- Item "Deletar" do menu "...". Abre a janela de confirmação da página. --}}
<x-floating-item @click="$dispatch('confirm-delete', {{ Js::from(['url' => $url, 'name' => $name]) }})">
    <x-slot:icon><x-icon.trash class="size-6" /></x-slot:icon>
    {{ $slot }}
</x-floating-item>
