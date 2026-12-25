<x-layouts.auth title="Entrar">
    <form method="POST" action="{{ route('login.store') }}" class="mx-auto flex max-w-[450px] flex-col">
        @csrf

        <h1 class="text-xl leading-[15px] font-medium">Faça login:</h1>

        <div class="mt-[30px] flex flex-col gap-5">
            <x-input size="login" name="email" label="E-mail" type="email" autocomplete="username" required autofocus />
            <x-input size="login" name="password" label="Senha" type="password" autocomplete="current-password" required />
        </div>

        <x-button type="submit" class="mt-[30px] h-[45px]! text-lg" data-busy="Entrando…">Entrar</x-button>
    </form>
</x-layouts.auth>
