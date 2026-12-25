@props(['title', 'bell' => true])

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans text-ink antialiased" x-data="{ menuOpen: false }" @keydown.escape.window="menuOpen = false">
    {{-- Com a gaveta aberta, o teclado e os leitores de tela não alcançam a página de trás. --}}
    <div @isset($drawer) inert @endisset>
        <x-sidebar />

        <div class="lg:pl-[188px]">
            {{-- No celular: menu e avatar na primeira linha, barra de ações na segunda. --}}
            <header class="relative flex flex-wrap items-center gap-4 p-4 lg:h-[79px] lg:flex-nowrap lg:items-start lg:gap-[85px] lg:pt-[30px] lg:pr-[25px] lg:pb-0 lg:pl-[15px]">
                <button type="button" class="shrink-0 lg:hidden" aria-label="Abrir menu" @click="menuOpen = true">
                    <x-icon.menu class="size-7 text-primary" />
                </button>

                <div class="order-last w-full lg:order-none lg:w-auto lg:min-w-0 lg:flex-1">
                    {{ $toolbar ?? '' }}
                </div>

                {{-- O sino fica a 24px da busca, dentro do espaço de 85px entre ela e o avatar. --}}
                <div @class(['flex min-w-0 flex-1 items-center justify-end gap-5 lg:flex-none lg:items-start lg:gap-[31px]', 'lg:-ml-[61px]' => $bell])>
                    @if ($bell)
                        <x-upcoming-trips class="lg:mt-1" />
                    @endif

                    <x-user-menu />
                </div>
            </header>

            <main>
                {{ $slot }}
            </main>
        </div>
    </div>

    {{ $drawer ?? '' }}

    <x-flash :over-drawer="isset($drawer)" />
</body>
</html>
