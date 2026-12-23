<?php

namespace App\Http\Requests;

use App\Enums\TripRule;
use App\Enums\TripStatus;
use App\Http\Requests\Concerns\ValidatesPrice;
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
    use ValidatesPrice;

    private const SCHEDULE = ['departure_date', 'departure_time', 'arrival_date', 'arrival_time'];

    protected function prepareForValidation(): void
    {
        $this->readPrice('ticket_price');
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
            'ticket_price' => $this->priceRules(),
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
        return [$this->checkSchedule(...), $this->checkAvailability(...), $this->checkCompletion(...)];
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

        $vehicleId = $errors->has('vehicle_id') ? null : $this->integer('vehicle_id');
        $driverId = $errors->has('driver_id') ? null : $this->integer('driver_id');

        $problems = [
            'vehicle_id' => $vehicleId === null ? null : $availability->vehicleProblem($vehicleId),
            'driver_id' => $driverId === null ? null : $availability->driverProblem($driverId, $vehicleId),
        ];

        foreach (array_filter($problems) as $field => $problem) {
            $errors->add($field, $problem);
        }
    }

    /**
     * Uma viagem concluída deixa de contar como futura. Se ela ainda fosse sair, o limite de lugares não valeria mais.
     */
    private function checkCompletion(Validator $validator): void
    {
        if ($this->input('status') !== TripStatus::Completed->value || $validator->errors()->hasAny(['departure_date', 'departure_time'])) {
            return;
        }

        if ($this->moment('departure')->isFuture()) {
            $validator->errors()->add('status', 'A viagem só pode ser concluída depois da saída.');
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
            ...$this->priceMessages('ticket_price'),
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
