{{-- Janelas que mudam um pagamento, abertas pela gaveta do contrato. --}}
<x-form-window id="change-due-date" title="Mudar o vencimento" method="PUT" submit="Salvar" busy="Salvando…">
    Pagamento de <span class="text-ink" x-text="name"></span>. A data vai até o dia da saída.

    <x-slot:fields>
        <x-input size="modal" name="due_date" label="Vencimento" type="date" ::value="dueDate" min="{{ today()->format('Y-m-d') }}" ::max="lastDay" required autofocus />
    </x-slot:fields>
</x-form-window>

<x-form-window id="undo-receipt" title="Desfazer recebimento" method="DELETE" submit="Desfazer" busy="Salvando…">
    O pagamento de <span class="text-ink" x-text="name"></span> volta a ficar pendente. O log de atividade guarda o que foi desfeito.
</x-form-window>
