{{--
    A situação de um contrato que ainda vale. Ao escolher "Cancelado", aparece o que acontece com o que o cliente já pagou.
    O navegador pode trazer a opção de volta sozinho, ao voltar para a página. Por isso ela é lida do próprio campo.
--}}
@php
    $hasPaid = $contract->receivedAmount() > 0;
    $canChargeFee = $contract->canChargeFee();
@endphp

<div
    class="flex flex-col gap-5"
    x-data="contractCancellation({{ Js::from([
        'status' => request()->oldText('status', $contract->status->value),
        'fee' => request()->oldText('cancellation_fee'),
        'received' => (int) round($contract->receivedAmount() * 100),
    ]) }})"
    @pageshow.window="status = $refs.status.value"
>
    <x-select name="status" label="Situação" :options="$contract->status->nextOptions()" :value="$contract->status->value" :placeholder="false" required x-ref="status" @change="choose($el.value)" />

    @if ($canChargeFee)
        <fieldset x-show="isCanceling" x-cloak :disabled="! isCanceling" class="min-w-0">
            <x-price-input name="cancellation_fee" label="Multa (opcional)" x-model="fee" x-effect="$el.setCustomValidity(feeProblem)" />
        </fieldset>
    @endif

    <div x-show="isCanceling" x-cloak aria-live="polite" class="flex flex-col gap-2 text-sm leading-4 text-muted">
        @if ($canChargeFee)
            <p x-text="balance"></p>
        @elseif ($hasPaid)
            <p>A agência cancelou a viagem, então o cliente recebe de volta tudo o que pagou: {{ $contract->formattedReceived() }}.</p>
        @endif
        <p>O cancelamento é definitivo e libera o lugar na viagem.</p>
    </div>
</div>
