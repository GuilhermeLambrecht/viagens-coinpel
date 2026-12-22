{{-- Reproduz a tela "Usuários" do Figma com os mesmos dados, para comparar lado a lado. --}}
<x-layouts.app title="Componentes: listagem">
    <x-slot:toolbar>
        <x-toolbar :action="route('preview.list')" :add-url="route('preview.drawer')" add-label="Adicionar usuário" search-label="Pesquisar usuário">
            <x-slot:filters>
                <x-select name="status" label="Situação" :options="['active' => 'Ativo', 'blocked' => 'Bloqueado']" placeholder="Todas" />
            </x-slot:filters>
        </x-toolbar>
    </x-slot:toolbar>

    <x-table>
        <x-slot:head>
            <x-table.heading class="w-[268px]">Usuário</x-table.heading>
            <x-table.heading>E-mail</x-table.heading>
        </x-slot:head>

        @foreach (['Maria Antônia da Silva' => 'M.Antonia@gmail.com', 'Ricardo Martins' => 'R.Martins@gmail.com', 'João Melo' => 'J.Melo@gmail.com', 'Jones Radtke' => 'J.Radtke@gmail.com'] as $name => $email)
            <x-table.row>
                <x-table.cell label="Usuário">{{ $name }}</x-table.cell>
                <x-table.cell label="E-mail">{{ $email }}</x-table.cell>
                <x-table.actions>
                    <x-floating-item :href="route('preview.drawer')">
                        <x-slot:icon><x-icon.edit class="size-[26px]" /></x-slot:icon>
                        Editar usuário
                    </x-floating-item>
                    <x-floating-item>
                        <x-slot:icon><x-icon.block class="size-[22px]" /></x-slot:icon>
                        Bloquear usuário
                    </x-floating-item>
                    <x-floating-item>
                        <x-slot:icon><x-icon.trash class="size-6" /></x-slot:icon>
                        Deletar usuário
                    </x-floating-item>
                </x-table.actions>
            </x-table.row>
        @endforeach
    </x-table>

    @if ($drawer)
        <x-drawer title="Usuário" :close-url="route('preview.list')">
            <x-slot:header-action>
                <button type="button" aria-label="Deletar usuário"><x-icon.trash class="size-[21px]" /></button>
            </x-slot:header-action>

            <x-drawer.body>
                <x-input name="name" label="Nome completo" value="Maria Antônia da Silva" />
                <x-input name="email" label="E-mail" type="email" value="M.Antonia@gmail.com" />
                <x-input name="password" label="Senha provisória" type="password" />
            </x-drawer.body>

            <x-drawer.footer>
                <x-button>Finalizar cadastro</x-button>
                <x-button variant="outline" :href="route('preview.list')">Cancelar</x-button>
            </x-drawer.footer>
        </x-drawer>
    @endif
</x-layouts.app>
