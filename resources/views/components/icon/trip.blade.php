@props(['active' => false])

{{-- Ônibus com um documento na frente. No item ativo do menu o documento fica verde. --}}
<svg {{ $attributes }} viewBox="0 0 33 32" aria-hidden="true">
    <path fill="currentColor" d="M27 11h2v4h-2zM3 11h2v4H3zm17 9h2v2h-2zm-10 0h2v2h-2z"/><path fill="currentColor" d="M21 4H11a5.006 5.006 0 0 0-5 5v14a2 2 0 0 0 2 2v3h2v-3h12v3h2v-3a2.003 2.003 0 0 0 2-2V9a5.006 5.006 0 0 0-5-5m3 6v6H8v-6ZM11 6h10a2.995 2.995 0 0 1 2.816 2H8.184A2.995 2.995 0 0 1 11 6M8 23v-5h16.001l.001 5Z"/>
    <g
        transform="translate(15.4 12.5)"
        class="{{ $active ? 'fill-document' : 'fill-primary' }}"
        stroke="currentColor"
        stroke-linecap="round"
        stroke-linejoin="round"
    >
        <path d="M16.5 15.5v-7l-5-5h-5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2m-10-5h5m-5 2h7m-7 2h3"/>
        <path d="M11.5 3.5v3a2 2 0 0 0 2 2h3"/>
    </g>
</svg>
