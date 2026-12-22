{{-- Aviso do que acabou de acontecer. Some sozinho, e o de erro fica mais tempo na tela. --}}
@foreach (['success' => ['border-success', 'status', 5000], 'error' => ['border-danger', 'alert', 10000]] as $type => [$border, $role, $duration])
    @if (session($type))
        <p
            role="{{ $role }}"
            x-data="{ visible: true }"
            x-init="setTimeout(() => visible = false, {{ $duration }})"
            x-show="visible"
            x-transition.opacity
            class="{{ $border }} fixed bottom-6 left-1/2 z-30 w-max max-w-[calc(100%-32px)] -translate-x-1/2 rounded-field border-l-4 bg-white px-5 py-3 text-sm shadow-card"
        >{{ session($type) }}</p>
    @endif
@endforeach
