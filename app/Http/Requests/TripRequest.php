<?php

namespace App\Http\Requests;

use App\Enums\TripRule;
use App\Enums\TripStatus;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Services\TripAvailability;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TripRequest extends FormRequest
{
    private const SCHEDULE = ['departure_date', 'departure_time', 'arrival_date', 'arrival_time'];

    protected function prepareForValidation(): void
    {
        $price = $this->input('ticket_price');

        // Valor no formato brasileiro: "R$ 1.250,00" vira "1250.00".
        if (is_string($price) && preg_match('/^(?:R\$)?\s*(\d{1,3}(?:\.\d{3})+|\d+)(,\d{1,2})?$/D', trim($price), $parts)) {
            $this->merge(['ticket_price' => str_replace('.', '', $parts[1]).str_replace(',', '.', $parts[2] ?? '')]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(TripStatus::class)],
            'name' => ['required', 'string', 'max:255'],
            'rule' => ['required', Rule::enum(TripRule::class)],
            // Os limites recusam o ano digitado errado. Com dois números, 30/03/27 chega como 0027-03-30.
            'departure_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:+5 years'],
            'departure_time' => ['required', 'date_format:H:i'],
            'origin' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
            'ticket_price' => ['bail', 'required', 'decimal:0,2', 'between:0,99999.99'],
            'arrival_date' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:+5 years'],
            'arrival_time' => ['required', 'date_format:H:i'],
            'vehicle_id' => ['bail', 'required', 'integer', Rule::exists(Vehicle::class, 'id')],
            'driver_id' => ['bail', 'required', 'integer', Rule::exists(Driver::class, 'id')],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [$this->checkSchedule(...), $this->checkAvailability(...)];
    }

    private function checkSchedule(Validator $validator): void
    {
        if (! $validator->errors()->hasAny(self::SCHEDULE) && $this->moment('arrival')->lte($this->moment('departure'))) {
            $validator->errors()->add('arrival_time', 'A chegada deve ser depois da saída.');
        }
    }

    /**
     * Só confere com o horário certo. Uma viagem cancelada não ocupa ninguém, então pode ser salva sem conferência.
     */
    private function checkAvailability(Validator $validator): void
    {
        $errors = $validator->errors();

        if ($errors->hasAny(['status', ...self::SCHEDULE]) || $this->input('status') === TripStatus::Canceled->value) {
            return;
        }

        $availability = new TripAvailability($this->moment('departure'), $this->moment('arrival'), $this->route('trip'));

        $problems = [
            'vehicle_id' => $errors->has('vehicle_id') ? null : $availability->vehicleProblem($this->integer('vehicle_id')),
            'driver_id' => $errors->has('driver_id') ? null : $availability->driverProblem($this->integer('driver_id')),
        ];

        foreach (array_filter($problems) as $field => $problem) {
            $errors->add($field, $problem);
        }
    }

    /**
     * Dados no formato da tabela, com data e horário juntos.
     *
     * @return array<string, mixed>
     */
    public function tripData(): array
    {
        return [
            ...Arr::except($this->validated(), self::SCHEDULE),
            'departure_at' => $this->moment('departure'),
            'arrival_at' => $this->moment('arrival'),
        ];
    }

    private function moment(string $prefix): Carbon
    {
        return Carbon::createFromFormat('!Y-m-d H:i', $this->input("{$prefix}_date").' '.$this->input("{$prefix}_time"));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            '*.date_format' => 'Informe um valor válido no campo :attribute.',
            'departure_date.after_or_equal' => 'Informe uma data a partir do ano 2000.',
            '*.before_or_equal' => 'Informe uma data de até 5 anos à frente.',
            'ticket_price.decimal' => 'Informe um valor como R$ 40,00.',
            'ticket_price.between' => 'O valor deve ficar entre R$ 0,00 e R$ 99.999,99.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nome da viagem',
            'rule' => 'regra',
            'departure_date' => 'data',
            'departure_time' => 'horário de saída',
            'origin' => 'origem',
            'destination' => 'destino',
            'ticket_price' => 'valor da passagem avulsa',
            'arrival_date' => 'data de chegada',
            'arrival_time' => 'horário de chegada',
            'vehicle_id' => 'veículo',
            'driver_id' => 'motorista',
        ];
    }
}
