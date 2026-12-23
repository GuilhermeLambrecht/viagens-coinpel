@props(['title'])

<section class="min-w-0 rounded-field bg-white p-5 shadow-panel">
    <h2 class="font-medium">{{ $title }}</h2>
    <p class="mt-1 mb-6 text-sm text-muted">Sem contar as canceladas</p>

    {{ $slot }}
</section>
