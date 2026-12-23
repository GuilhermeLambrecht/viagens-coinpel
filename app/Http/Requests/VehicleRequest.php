<?php

namespace App\Http\Requests;

use App\Enums\Amenity;
use App\Enums\SeatType;
use App\Enums\VehicleType;
use App\Models\Trip;
use App\Models\Vehicle;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VehicleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Sem nenhuma comodidade marcada, o navegador não envia o campo.
        $this->mergeIfMissing(['amenities' => []]);

        if (is_string($this->input('plate'))) {
            $this->merge(['plate' => Str::upper(str_replace(['-', ' '], '', $this->input('plate')))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $vehicle = $this->route('vehicle');

        return [
            'prefix' => ['bail', 'required', 'integer', 'between:1,999999', Rule::unique(Vehicle::class)->ignore($vehicle)],
            'name' => ['required', 'string', 'max:255'],
            // Modelo antigo (IVS2622) ou Mercosul (IVS2C22).
            'plate' => ['bail', 'required', 'string', 'regex:/^[A-Z]{3}\d[A-Z\d]\d{2}$/', Rule::unique(Vehicle::class)->ignore($vehicle)],
            'model' => ['required', 'string', 'max:255'],
            'chassis' => ['required', 'string', 'max:255'],
            'capacity' => ['bail', 'required', 'integer', 'between:1,100', $this->fitsWhoAlreadyBought(...), $this->suitsTheDrivers(...)],
            'type' => ['required', Rule::enum(VehicleType::class)],
            'seat_type' => ['required', Rule::enum(SeatType::class)],
            'year' => ['required', 'integer', 'between:1950,'.(now()->year + 1)],
            'amenities' => ['array'],
            'amenities.*' => ['distinct', Rule::enum(Amenity::class)],
        ];
    }

    /**
     * Ao diminuir a capacidade, quem comprou uma viagem que ainda vai sair precisa continuar com lugar.
     */
    private function fitsWhoAlreadyBought(string $attribute, mixed $value, Closure $fail): void
    {
        $vehicle = $this->route('vehicle');

        if (! $vehicle || $value >= $vehicle->capacity) {
            return;
        }

        $fullest = $vehicle->trips()->upcoming()->withCount('soldSeats')->orderByDesc('sold_seats_count')->first();

        if ($fullest?->sold_seats_count > $value) {
            $fail("A viagem {$fullest->nameWithDate()} já tem {$fullest->sold_seats_count} lugares vendidos.");
        }
    }

    /**
     * Ao aumentar a capacidade, quem vai dirigir precisa continuar com a CNH certa para o veículo.
     */
    private function suitsTheDrivers(string $attribute, mixed $value, Closure $fail): void
    {
        $vehicle = $this->route('vehicle');

        if (! $vehicle || $value <= $vehicle->capacity) {
            return;
        }

        $trip = $vehicle->trips()->notArrived()->with('driver')->orderBy('departure_at')->get()
            ->first(fn (Trip $trip) => $trip->driver->canDrive($vehicle) && ! $trip->driver->license_category->canCarry((int) $value));

        if ($trip) {
            $fail("O motorista da viagem {$trip->nameWithDate()} não tem CNH D ou E.");
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['plate.regex' => 'Informe uma placa válida, como IVS-2622 ou IVS2C22.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'prefix' => 'prefixo',
            'name' => 'nome de identificação',
            'plate' => 'placa',
            'model' => 'modelo',
            'chassis' => 'chassi',
            'capacity' => 'capacidade',
            'type' => 'tipo de ônibus',
            'seat_type' => 'bancada',
            'year' => 'ano',
            'amenities' => 'comodidades',
            'amenities.*' => 'comodidade',
        ];
    }
}
