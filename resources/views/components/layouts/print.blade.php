@props(['title', 'backUrl'])

{{-- Página no formato do papel. Os botões aparecem só na tela. --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans text-ink antialiased" x-data>
    <div class="flex gap-[15px] p-4 lg:pt-[30px] lg:pl-[30px] print:hidden">
        <x-button variant="light" :href="$backUrl" class="w-28">Voltar</x-button>
        <x-button class="w-28" @click="window.print()">Imprimir</x-button>
    </div>

    <main class="mx-auto max-w-[800px] p-4 text-sm print:max-w-none print:p-0">
        <img src="{{ asset('images/coinpel.png') }}" alt="COINPEL" width="460" height="304" class="h-[66px] w-auto">

        {{ $slot }}
    </main>
</body>
</html>
