<?php

namespace App\Http\Requests\Concerns;

/**
 * A multa sai do que o cliente já pagou, então não pode passar disso.
 */
trait ValidatesCancellationFee
{
    use ValidatesPrice;

    /**
     * @return list<string>
     */
    private function feeRules(): array
    {
        return [...$this->priceRules('nullable'), "max:{$this->route('contract')->receivedAmount()}"];
    }

    /**
     * @return array<string, string>
     */
    private function feeMessages(string $field): array
    {
        return [
            ...$this->priceMessages($field),
            "{$field}.max" => "A multa não pode passar do que o cliente já pagou, {$this->route('contract')->formattedReceived()}.",
        ];
    }
}
