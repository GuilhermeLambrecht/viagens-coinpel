{{-- Aviso do que acabou de ser feito. Some sozinho depois de cinco segundos. --}}
@if (session('success'))
    <p
        role="status"
        x-data="{ visible: true }"
        x-init="setTimeout(() => visible = false, 5000)"
        x-show="visible"
        x-transition.opacity
        class="fixed bottom-6 left-1/2 z-30 w-max max-w-[calc(100%-32px)] -translate-x-1/2 rounded-field border-l-4 border-success bg-white px-5 py-3 text-sm shadow-card"
    >{{ session('success') }}</p>
@endif
