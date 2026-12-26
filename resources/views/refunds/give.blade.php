{{-- Janela que registra um reembolso, aberta pelo menu de uma lista ou pela gaveta do contrato. --}}
<x-form-window id="refund-client" title="Reembolsar cliente" submit="Reembolsar" busy="Salvando…">
    Devolver <span class="text-ink"><span x-text="price"></span> para <span x-text="name"></span></span>.

    <x-slot:fields>
        <input type="hidden" name="refund_amount" :value="amount">
        <x-select size="modal" name="refund_method" label="Forma do reembolso" :options="App\Enums\PaymentMethod::options()" required autofocus />
    </x-slot:fields>
</x-form-window>
