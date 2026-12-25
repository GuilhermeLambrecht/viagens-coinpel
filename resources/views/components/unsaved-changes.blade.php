{{--
    Fica dentro de um formulário e pergunta antes de perder o que foi digitado nele, seja qual for o jeito de sair da página.
    Um link com data-discard sai sem perguntar.
--}}
<x-dialog id="confirm-discard" title="Descartar o que foi digitado?" x-data="unsavedChanges({{ Js::from(session()->hasOldInput()) }})">
    Os dados ainda não foram salvos e serão perdidos.

    <x-slot:actions>
        <x-button variant="outline" @click="$root.close()" autofocus>Continuar</x-button>
        <x-button @click="discard()">Descartar</x-button>
    </x-slot:actions>
</x-dialog>
