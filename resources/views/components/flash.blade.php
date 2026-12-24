@props(['overDrawer' => false])

{{--
    Aviso do que acabou de acontecer. Some sozinho ou com um toque, e o de erro fica mais tempo na tela.
    No celular, a gaveta ocupa a tela toda, e o aviso vai para cima, para não cobrir os botões dela.
--}}
@foreach (['success' => ['border-success', 'status', 5000], 'error' => ['border-danger', 'alert', 10000]] as $type => [$border, $role, $duration])
    @if (session($type))
        <p
            role="{{ $role }}"
            x-data="{ visible: true }"
            x-init="setTimeout(() => visible = false, {{ $duration }})"
            x-show="visible"
            x-transition.opacity
            @click="visible = false"
            @class([
                $border,
                'fixed left-1/2 z-50 w-max max-w-[calc(100%-32px)] -translate-x-1/2 rounded-field border-l-4 bg-white px-5 py-3 text-sm shadow-card',
                'bottom-6' => ! $overDrawer,
                'top-4 sm:top-auto sm:bottom-6' => $overDrawer,
            ])
        >{{ session($type) }}</p>
    @endif
@endforeach
