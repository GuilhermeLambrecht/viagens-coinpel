{{-- Os pagamentos de um contrato, na gaveta dele. Em um contrato cancelado, só interessa o que já foi recebido. --}}
@php
    $isCollectable = $contract->isCollectable();
    $isCanceled = $contract->status === App\Enums\ContractStatus::Canceled;
    $payments = $isCanceled ? $contract->payments->filter->isReceived() : $contract->payments;
    $lastDay = $contract->trip->departure_at->format('Y-m-d');
@endphp

@if ($payments->isNotEmpty())
    <section aria-labelledby="payments-title" class="mb-2.5">
        <h3 id="payments-title" class="leading-[19px] font-medium">Pagamentos</h3>

        @if ($contract->trip->status === App\Enums\TripStatus::Canceled)
            <p class="mt-2 text-sm leading-4 text-muted">A viagem foi cancelada, então nada mais é recebido.</p>
        @endif

        <ul class="mt-2 divide-y divide-line text-sm leading-5 text-muted">
            @foreach ($payments as $payment)
                @php
                    $name = "{$payment->formattedAmount()} de {$contract->description()}";
                    // Com várias parcelas, o leitor de tela diz de qual é cada botão.
                    $which = "{$payment->formattedAmount()}, com vencimento em {$payment->due_date->format('d/m/Y')}";
                    $window = fn (string $id, string $route) => Js::from(['id' => $id, 'url' => route($route, $payment), 'name' => $name, 'dueDate' => $payment->due_date->format('Y-m-d'), 'lastDay' => $lastDay]);
                @endphp

                <li class="flex items-start justify-between gap-4 py-2.5">
                    <p class="min-w-0 break-words">
                        <span class="block text-ink">{{ $payment->formattedAmount() }}</span>
                        @if ($payment->isReceived())
                            {{ $payment->receipt() }}
                        @elseif (! $isCollectable)
                            Não recebido
                        @elseif ($payment->isLate())
                            Venceu em {{ $payment->due_date->format('d/m/Y') }} <x-tag>Atrasado</x-tag>
                        @else
                            Vence em {{ $payment->due_date->format('d/m/Y') }}
                        @endif
                    </p>

                    <div class="flex shrink-0 gap-4 text-primary">
                        @if ($payment->isReceived())
                            @unless ($isCanceled)
                                <button type="button" class="hover:underline" aria-label="Desfazer o recebimento de {{ $which }}" @click="$dispatch('open-window', {{ $window('undo-receipt', 'payments.undo-receipt') }})">Desfazer</button>
                            @endunless
                        @elseif ($isCollectable)
                            @if ($lastDay >= today()->format('Y-m-d'))
                                <button type="button" class="hover:underline" aria-label="Mudar data de {{ $which }}" @click="$dispatch('open-window', {{ $window('change-due-date', 'payments.update') }})">Mudar data</button>
                            @endif
                            <button type="button" class="font-medium hover:underline" aria-label="Receber {{ $which }}" @click="$dispatch('open-window', {{ $window('receive-payment', 'payments.receive') }})">Receber</button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif
