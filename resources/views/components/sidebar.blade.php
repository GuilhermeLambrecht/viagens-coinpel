{{-- Fundo escuro atrás do menu, só no celular. --}}
<div x-show="menuOpen" x-cloak x-transition.opacity class="fixed inset-0 z-30 bg-black/40 lg:hidden" @click="menuOpen = false"></div>

{{-- No celular, o menu fechado fica invisível para o teclado também não entrar nele. --}}
<aside
    class="invisible fixed inset-y-0 left-0 z-30 w-[188px] -translate-x-full overflow-y-auto bg-primary pt-[22px] transition-[translate,visibility] lg:visible lg:translate-x-0"
    :class="menuOpen && 'visible! translate-x-0!'"
>
    <button type="button" class="absolute top-2 right-2 text-menu-text lg:hidden" aria-label="Fechar menu" @click="menuOpen = false">
        <x-icon.close class="size-[21px]" />
    </button>

    <img src="{{ asset('images/coinpel-white.png') }}" alt="COINPEL" width="124" height="82" class="ml-[34px]">

    <nav class="mt-[31px] flex flex-col gap-[25px] pb-6" aria-label="Menu principal">
        <x-sidebar.link route="clients" label="Clientes"><x-icon.users-filled class="size-[27px]" /></x-sidebar.link>
        <x-sidebar.link route="drivers" label="Motoristas"><x-icon.users class="size-[27px]" /></x-sidebar.link>
        <x-sidebar.link route="statistics" label="Estatísticas"><x-icon.chart class="size-[27px]" /></x-sidebar.link>
        <x-sidebar.link route="vehicles" label="Veículos"><x-icon.bus class="size-8" /></x-sidebar.link>
        <x-sidebar.link route="trips" label="Viagens"><x-icon.trip class="h-8 w-[33px]" :active="request()->routeIs('trips.*')" /></x-sidebar.link>
        <x-sidebar.link route="contracts" label="Contratos"><x-icon.contract class="size-6" /></x-sidebar.link>
        <x-sidebar.link route="packages" label="Pacotes"><x-icon.wallet class="size-[31px]" /></x-sidebar.link>
    </nav>
</aside>
