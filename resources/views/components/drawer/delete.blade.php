@props(['url', 'name', 'label'])

{{-- Lixeira do topo da gaveta. Abre a janela de confirmação da página. --}}
<button type="button" aria-label="{{ $label }}" @click="$dispatch('confirm-delete', {{ Js::from(['url' => $url, 'name' => $name]) }})">
    <x-icon.trash class="size-[21px]" />
</button>
