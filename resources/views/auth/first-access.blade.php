<x-layouts.auth title="Criar nova senha">
    {{-- No Figma a janela cobre a parte de baixo do logo. A margem é proporcional à largura para manter isso no celular. --}}
    <section class="relative -mt-[26%] max-w-[455px] rounded-field bg-white p-[30px] shadow-modal" role="dialog" aria-labelledby="first-access-title">
        {{-- Sem trocar a senha não há acesso, então fechar a janela é sair. --}}
        <form method="POST" action="{{ route('logout') }}" class="absolute top-[26px] right-[30px] leading-none text-icon-soft">
            @csrf
            <button type="submit" aria-label="Sair sem trocar a senha"><x-icon.letter-x class="h-[13px] w-3" /></button>
        </form>

        <h1 id="first-access-title" class="leading-[19px] font-medium">Crie uma nova senha:</h1>
        <p class="mt-2 leading-[19px] text-muted">No seu primeiro acesso é necessário trocar a senha provisória. É obrigatório que a senha tenha no mínimo 8 caracteres.</p>

        <form method="POST" action="{{ route('first-access.update') }}" class="mt-[18px] flex flex-col gap-5">
            @csrf
            @method('PUT')

            <x-input size="modal" name="password" label="Nova senha" type="password" autocomplete="new-password" minlength="8" required autofocus />
            <x-input size="modal" name="password_confirmation" label="Repetir senha" type="password" autocomplete="new-password" minlength="8" required />

            <x-button type="submit" class="mt-2.5" data-busy="Salvando…">Confirmar</x-button>
        </form>
    </section>
</x-layouts.auth>
