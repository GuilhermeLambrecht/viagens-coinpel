{{-- O acerto com o cliente, na gaveta de um contrato cancelado ou de uma viagem cancelada: a multa e o que é devolvido. --}}
@if ($contract->isSettling())
    @php
        $hasFee = $contract->cancellation_fee > 0;
        $window = fn (string $id, string $route) => Js::from([
            'id' => $id,
            'url' => route($route, $contract),
            'name' => $contract->description(),
            'amount' => $contract->refundAmount(),
            'price' => $contract->formattedRefund(),
            'fee' => $hasFee ? $contract->formattedFee() : '',
        ]);
    @endphp

    <section aria-labelledby="refund-title" class="mb-2.5">
        <h3 id="refund-title" class="leading-[19px] font-medium">Reembolso</h3>

        <ul class="mt-2 divide-y divide-line text-sm leading-5 text-muted">
            @if ($hasFee || $contract->canChangeFee())
                <li class="flex items-start justify-between gap-4 py-2.5">
                    <p class="min-w-0 break-words">
                        <span class="block text-ink">{{ $hasFee ? $contract->formattedFee() : 'Sem multa' }}</span>
                        {{ $hasFee ? 'Multa, que fica com a agência' : 'O cliente recebe tudo o que pagou' }}
                    </p>
                    @if ($contract->canChangeFee())
                        <button type="button" class="shrink-0 text-primary hover:underline" @click="$dispatch('open-window', {{ $window('change-fee', 'contracts.update-fee') }})">Mudar multa</button>
                    @endif
                </li>
            @endif

            <li class="flex items-start justify-between gap-4 py-2.5">
                @if ($contract->refund)
                    <p class="min-w-0 break-words">
                        <span class="block text-ink">{{ $contract->refund->formattedAmount() }}</span>
                        {{ $contract->refund->receipt() }}
                    </p>
                    <button type="button" class="shrink-0 text-primary hover:underline" aria-label="Desfazer o reembolso" @click="$dispatch('open-window', {{ $window('undo-refund', 'contracts.undo-refund') }})">Desfazer</button>
                @elseif ($contract->isToRefund())
                    <p class="min-w-0 break-words">
                        <span class="block text-ink">{{ $contract->formattedRefund() }}</span>
                        <x-tag :spaced="false">A reembolsar</x-tag>
                    </p>
                    <button type="button" class="shrink-0 font-medium text-primary hover:underline" @click="$dispatch('open-window', {{ $window('refund-client', 'contracts.refund') }})">Reembolsar</button>
                @else
                    <p>Nada a devolver: a multa é tudo o que o cliente pagou.</p>
                @endif
            </li>
        </ul>
    </section>
@endif
