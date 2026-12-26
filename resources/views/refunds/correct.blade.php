{{-- Janelas que corrigem um reembolso, abertas pela gaveta do contrato. --}}
<x-form-window id="change-fee" title="Mudar a multa" method="PUT" submit="Salvar" busy="Salvando…">
    Contrato de <span class="text-ink" x-text="name"></span>. A multa vai até {{ $contract->formattedReceived() }}, que é o que o cliente já pagou.

    <x-slot:fields>
        <x-price-input size="modal" name="fee" label="Multa" x-model="fee" autofocus />
    </x-slot:fields>
</x-form-window>

<x-form-window id="undo-refund" title="Desfazer reembolso" method="DELETE" submit="Desfazer" busy="Salvando…">
    O reembolso de <span class="text-ink"><span x-text="price"></span> para <span x-text="name"></span></span> volta a ficar pendente. O log de atividade guarda o que foi desfeito.
</x-form-window>
