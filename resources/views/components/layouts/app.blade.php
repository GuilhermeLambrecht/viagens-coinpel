@props(['title'])

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans text-ink antialiased" x-data="{ menuOpen: false }" @keydown.escape.window="menuOpen = false">
    <x-sidebar />

    <div class="lg:pl-[188px]">
        {{-- No celular: menu e avatar na primeira linha, barra de ações na segunda. --}}
        <header class="flex flex-wrap items-center gap-4 p-4 lg:h-[79px] lg:flex-nowrap lg:items-start lg:gap-[85px] lg:pt-[30px] lg:pr-[25px] lg:pb-0 lg:pl-[15px]">
            <button type="button" class="lg:hidden" aria-label="Abrir menu" @click="menuOpen = true">
                <x-icon.menu class="size-7 text-primary" />
            </button>

            <div class="order-last w-full lg:order-none lg:w-auto lg:min-w-0 lg:flex-1">
                {{ $toolbar ?? '' }}
            </div>

            <x-user-menu class="ml-auto shrink-0" />
        </header>

        <main>
            {{ $slot }}
        </main>
    </div>

    <x-flash />
</body>
</html>
