<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ShowsProblemAsNotice;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Muda o vencimento de um pagamento, até o dia da saída da viagem.
 */
class PaymentRequest extends FormRequest
{
    use ShowsProblemAsNotice;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['due_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:today', "before_or_equal:{$this->lastDay()->toDateString()}"]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['due_date.*' => "O vencimento deve ficar entre hoje e o dia da saída, {$this->lastDay()->format('d/m/Y')}."];
    }

    private function lastDay(): CarbonInterface
    {
        return $this->route('payment')->contract->trip->departure_at;
    }
}
