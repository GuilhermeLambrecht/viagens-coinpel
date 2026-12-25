{{-- Todas as páginas de erro, inclusive as do Laravel. Não usa a sessão nem o banco, porque o erro pode ter vindo deles. --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-white px-5 py-10 font-sans text-ink antialiased">
    <main class="flex max-w-[460px] flex-col items-center text-center">
        <img src="{{ asset('images/coinpel.png') }}" alt="COINPEL" width="230" height="152">

        <p class="mt-10 text-muted">Erro @yield('code')</p>
        <h1 class="mt-2 text-xl leading-[27px] font-medium">@yield('message')</h1>

        <x-button :href="url('/')" class="mt-[30px] w-[214px]">Ir para o início</x-button>
    </main>
</body>
</html>
