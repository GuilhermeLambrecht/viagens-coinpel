<?php

namespace App\Http\Requests;

use App\Enums\ContractStatus;
use App\Models\Client;
use App\Models\Package;
use App\Models\Trip;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ContractRequest extends FormRequest
{
    private ?Trip $trip = null;

    private ?Package $package = null;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $status = ['status' => ['required', Rule::enum(ContractStatus::class)]];

        // Depois de cadastrado, só a situação do contrato muda.
        if ($this->route('contract')) {
            return $status;
        }

        return [
            'client_id' => ['bail', 'required', 'integer', Rule::exists(Client::class, 'id')],
            'purchase' => ['bail', 'required', 'regex:/^[0-9]{1,18}(-[0-9]{1,18})?$/D', $this->isForSale(...)],
            ...$status,
        ];
    }

    /**
     * O campo traz a viagem e, se não for passagem avulsa, o pacote: "5" ou "5-3".
     */
    private function isForSale(string $attribute, mixed $value, Closure $fail): void
    {
        [$tripId, $packageId] = explode('-', $value) + [1 => null];

        $this->trip = Trip::upcoming()->find($tripId);
        $this->package = $this->trip?->packages()->find($packageId);

        if (! $this->trip || ($packageId && ! $this->package)) {
            $fail('Escolha uma opção de uma viagem em andamento que ainda não saiu.');
        }
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [$this->checkSeat(...)];
    }

    /**
     * Cada contrato vale por uma pessoa: o cliente não compra a mesma viagem duas vezes, e não se vende mais do que os lugares do veículo.
     */
    private function checkSeat(Validator $validator): void
    {
        $contract = $this->route('contract');
        $alreadyHasSeat = $contract && $contract->status !== ContractStatus::Canceled;
        $willBeCanceled = $this->input('status') === ContractStatus::Canceled->value;

        if ($validator->errors()->isNotEmpty() || $alreadyHasSeat || $willBeCanceled) {
            return;
        }

        $trip = $contract->trip ?? $this->trip;
        $clientId = $contract->client_id ?? $this->integer('client_id');

        if ($trip->soldSeats()->where('client_id', $clientId)->exists()) {
            $validator->errors()->add($contract ? 'status' : 'client_id', 'Este cliente já tem outro contrato nesta viagem.');
        } elseif ($trip->seatsLeft() === 0) {
            $validator->errors()->add($contract ? 'status' : 'purchase', "A viagem {$trip->name} não tem mais lugares.");
        }
    }

    /**
     * Dados de um contrato novo. O valor é copiado, então não muda se o pacote ou a passagem mudar de preço depois.
     *
     * @return array<string, mixed>
     */
    public function contractData(): array
    {
        return [
            ...$this->safe()->only(['client_id', 'status']),
            'trip_id' => $this->trip->id,
            'package_id' => $this->package?->id,
            'price' => $this->package->price ?? $this->trip->ticket_price,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['purchase.regex' => 'Escolha uma opção válida no campo :attribute.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'client_id' => 'cliente',
            'purchase' => 'passagem ou pacote',
            'status' => 'situação',
        ];
    }
}
