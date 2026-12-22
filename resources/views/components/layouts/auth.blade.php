@props(['title'])

{{-- Telas de entrada: conteúdo à esquerda e ilustração à direita. No celular fica só o conteúdo. --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen bg-white font-sans text-ink antialiased lg:grid-cols-2">
    <main class="px-5 pt-[15.4vh] pb-10">
        <div class="mx-auto max-w-[460px]">
            <img src="{{ asset('images/coinpel.png') }}" alt="COINPEL" width="460" height="304" class="w-full">

            {{ $slot }}
        </div>
    </main>

    <div class="relative hidden overflow-hidden bg-primary lg:block">
        <img src="{{ asset('images/login-illustration.webp') }}" alt="" class="absolute inset-x-0 bottom-0 w-full opacity-20">
    </div>
</body>
</html>
