<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ShowsProblemAsNotice;
use App\Http\Requests\Concerns\ValidatesCancellationFee;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Corrige a multa de um contrato já cancelado.
 */
class CancellationFeeRequest extends FormRequest
{
    use ShowsProblemAsNotice, ValidatesCancellationFee;

    protected function prepareForValidation(): void
    {
        $this->readPrice('fee');
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['fee' => $this->feeRules()];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->feeMessages('fee');
    }

    public function fee(): string
    {
        return $this->validated('fee') ?? '0';
    }
}
