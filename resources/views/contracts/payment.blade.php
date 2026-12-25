{{--
    Como o cliente vai pagar o que escolheu. A parte que não está em uso fica desativada, então os campos dela não são enviados.
    Fica dentro do saleForm, que faz as contas.
--}}
@php
    $dueDatesError = $errors->first('due_dates') ?: $errors->first('due_dates.*');
@endphp

<fieldset x-show="summary" x-cloak :disabled="! summary" class="flex min-w-0 flex-col gap-5">
    <x-price-input name="discount" label="Desconto (opcional)" x-model="discount" x-effect="$el.setCustomValidity(discountProblem)" />

    <fieldset x-show="total > 0" :disabled="total <= 0" class="relative min-w-0">
        <x-price-input name="down_payment" label="Entrada (opcional)" x-model="downPayment" x-effect="$el.setCustomValidity(downPaymentProblem)" />
        {{-- Ao lado do rótulo, como o "Cadastrar cliente novo". --}}
        <button type="button" @click="payAll()" class="absolute top-0 right-0 text-sm leading-4 text-primary hover:underline">Pagar tudo agora</button>
    </fieldset>

    <fieldset x-show="hasDownPayment" x-cloak :disabled="! hasDownPayment" class="min-w-0">
        <x-select name="down_payment_method" label="Forma de pagamento da entrada" :options="App\Enums\PaymentMethod::options()" required />
    </fieldset>

    <p x-show="balance" x-text="balance" aria-live="polite" class="text-sm leading-4 text-muted"></p>

    <fieldset x-show="rest > 0" :disabled="rest <= 0" class="flex min-w-0 flex-col gap-5 text-sm leading-4">
        <div x-show="maxInstallments > 1">
            <x-field name="installments" label="Parcelas">
                <div class="relative">
                    <select id="installments" class="field h-[37px] appearance-none pr-16 pl-[15px]" @change="setInstallments(Number($el.value))">
                        <template x-for="count in maxInstallments" :key="count">
                            <option :value="count" :selected="count === dueDates.length" x-text="installmentsLabel(count)"></option>
                        </template>
                    </select>
                    <x-icon.chevron-down class="pointer-events-none absolute top-1/2 right-[28px] h-[11px] w-[30px] -translate-y-1/2 text-line" />
                </div>
            </x-field>
        </div>

        <div role="group" aria-labelledby="due-dates-title" class="flex flex-col gap-[13px]">
            <p id="due-dates-title" class="text-muted">Vencimentos:</p>
            <template x-for="(dueDate, index) in dueDates" :key="index">
                <label class="flex items-center justify-between gap-5">
                    <span x-text="`${index + 1}ª parcela: ${format(amount(index))}`"></span>
                    <input
                        type="date"
                        name="due_dates[]"
                        class="field h-[37px] w-[160px] shrink-0 px-[15px]"
                        x-model="dueDates[index]"
                        :min="today"
                        :max="lastDay"
                        required
                        @if ($dueDatesError) aria-invalid="true" aria-describedby="due_dates-error" @endif
                    >
                </label>
            </template>
            @if ($dueDatesError)
                <p id="due_dates-error" class="text-error">{{ $dueDatesError }}</p>
            @endif
        </div>
    </fieldset>
</fieldset>
