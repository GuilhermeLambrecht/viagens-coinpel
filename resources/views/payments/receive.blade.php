{{-- Janela que recebe um pagamento, aberta pelo menu de uma lista ou pela gaveta do contrato. --}}
<x-form-window id="receive-payment" title="Receber pagamento" submit="Receber" busy="Salvando…">
    Pagamento de <span class="text-ink" x-text="name"></span>.

    <x-slot:fields>
        {{-- Um campo chamado "method" esconderia o método do próprio formulário. --}}
        <x-select size="modal" name="payment_method" label="Forma de pagamento" :options="App\Enums\PaymentMethod::options()" required autofocus />
    </x-slot:fields>
</x-form-window>
