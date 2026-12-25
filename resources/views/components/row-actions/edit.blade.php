@props(['url'])

{{-- Item "Editar" do menu "...". --}}
<x-floating-item :href="$url">
    <x-slot:icon><x-icon.edit class="size-[26px]" /></x-slot:icon>
    {{ $slot }}
</x-floating-item>
