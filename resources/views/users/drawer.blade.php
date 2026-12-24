@php
    $isOwnAccount = $user->is(auth()->user());
@endphp

<x-drawer.form title="Usuário" module="users" :record="$user" :name="$user->name" :deletable="auth()->user()->can('delete', $user)">
    <x-input name="name" label="Nome completo" :value="$user->name" maxlength="255" autocomplete="off" required autofocus />
    <x-input name="email" label="E-mail" type="email" :value="$user->email" maxlength="255" autocomplete="off" required />
    <x-input
        name="password"
        :label="$isOwnAccount ? 'Nova senha' : 'Senha provisória'"
        type="password"
        minlength="8"
        autocomplete="new-password"
        :placeholder="$user->exists ? 'Em branco, mantém a senha atual' : null"
        :required="! $user->exists"
    />
    @if (session()->hasOldInput() && ! $errors->has('password'))
        <p class="text-sm leading-4 text-muted">Se tinha digitado uma senha, digite de novo.</p>
    @endif
    @if ($isOwnAccount)
        <x-input name="current_password" label="Senha atual" type="password" autocomplete="current-password" placeholder="Para mudar e-mail ou senha" />
    @endif
</x-drawer.form>
