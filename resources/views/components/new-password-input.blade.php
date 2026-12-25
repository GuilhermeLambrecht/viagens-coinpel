{{-- Campo de senha nova. O navegador explica a regra antes de enviar, e o servidor confere de novo. --}}
<x-input :attributes="$attributes" type="password" autocomplete="new-password" minlength="8" pattern=".*(\p{L}.*\p{N}|\p{N}.*\p{L}).*" title="Use pelo menos uma letra e um número." />
