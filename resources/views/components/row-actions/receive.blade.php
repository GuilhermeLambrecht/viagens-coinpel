@props(['contract'])

{{-- Item "Receber pagamento" do menu "...", para o que vence primeiro no contrato. Abre a janela da página. --}}
@if ($contract->isCollectable() && $contract->nextPayment)
    <x-floating-item @click="$dispatch('open-window', {{ Js::from([
        'id' => 'receive-payment',
        'url' => route('payments.receive', $contract->nextPayment),
        'name' => $contract->nextPayment->formattedAmount().' de '.$contract->description(),
    ]) }})">
        <x-slot:icon><x-icon.wallet class="size-6" /></x-slot:icon>
        Receber pagamento
    </x-floating-item>
@endif
