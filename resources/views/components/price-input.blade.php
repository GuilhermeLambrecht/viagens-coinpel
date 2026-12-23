{{-- Campo de valor em reais, formatado enquanto se digita. --}}
<x-input :attributes="$attributes" x-mask:dynamic="'R$ ' + $money($input, ',', '.')" placeholder="R$ 0,00" inputmode="decimal" autocomplete="off" />
