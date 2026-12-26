@props(['contract'])

{{-- Item "Reembolsar cliente" do menu "...", para quem tem dinheiro a receber de volta. Abre a janela da página. --}}
@if ($contract->isToRefund())
    <x-floating-item @click="$dispatch('open-window', {{ Js::from([
        'id' => 'refund-client',
        'url' => route('contracts.refund', $contract),
        'name' => $contract->description(),
        'amount' => $contract->refundAmount(),
        'price' => $contract->formattedRefund(),
    ]) }})">
        <x-slot:icon><x-icon.wallet class="size-6" /></x-slot:icon>
        Reembolsar cliente
    </x-floating-item>
@endif
