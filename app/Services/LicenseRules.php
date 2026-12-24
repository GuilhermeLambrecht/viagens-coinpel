<?php

namespace App\Services;

use App\Enums\LicenseCategory;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Carbon\CarbonInterface;

/**
 * As regras da CNH: se ela serve para uma viagem, e o que não pode mudar no motorista e no veículo enquanto há viagem marcada.
 */
class LicenseRules
{
    private const MIN_AGE_FOR_BUS = 21;

    /**
     * O motivo para o motorista não poder fazer a viagem, ou null se a CNH dele serve.
     *
     * @param  Vehicle|null  $vehicle  Sem um veículo válido, a categoria ainda não é conferida.
     */
    public function tripProblem(Driver $driver, ?Vehicle $vehicle, CarbonInterface $arrival): ?string
    {
        if (! $driver->hasLicense()) {
            return 'Este motorista não tem CNH cadastrada.';
        }

        if ($driver->license_category === LicenseCategory::A) {
            return 'A CNH deste motorista é só para moto.';
        }

        if ($vehicle && ! $driver->canDrive($vehicle)) {
            return "Este veículo leva {$vehicle->capacity} passageiros e exige CNH D ou E. A deste motorista é {$driver->license_category->value}.";
        }

        if ($driver->licenseIsValidOn($arrival)) {
            return null;
        }

        $verb = $driver->licenseIsValidOn(today()) ? 'vence' : 'venceu';

        return "A CNH deste motorista {$verb} em {$driver->license_expires_at->format('d/m/Y')}, antes do fim da viagem.";
    }

    /**
     * O Código de Trânsito só dá as categorias D e E a partir dos 21 anos (artigo 145).
     */
    public function ageProblem(LicenseCategory $category, CarbonInterface $birthDate): ?string
    {
        return $category->allowsBus() && $birthDate->age < self::MIN_AGE_FOR_BUS
            ? 'Para a categoria D ou E, o motorista precisa ter pelo menos '.self::MIN_AGE_FOR_BUS.' anos.'
            : null;
    }

    /**
     * A CNH não pode deixar de servir para uma viagem que ainda precisa do motorista.
     * Só conta o que piora agora: um problema antigo não impede de editar os outros dados.
     *
     * @param  Driver  $edited  O mesmo motorista, com os dados novos.
     * @return array<string, string> O problema de cada campo do formulário.
     */
    public function editProblems(Driver $current, Driver $edited): array
    {
        if (! $current->hasLicense()) {
            return [];
        }

        $trips = $current->trips()->notArrived()->with('vehicle')->orderBy('departure_at')->get();

        $affected = $edited->hasLicense() ? [
            'license_category' => $trips->first(fn (Trip $trip) => $current->canDrive($trip->vehicle) && ! $edited->canDrive($trip->vehicle)),
            'license_expiry' => $trips->first(fn (Trip $trip) => $current->licenseIsValidOn($trip->arrival_at) && ! $edited->licenseIsValidOn($trip->arrival_at)),
        ] : ['has_license' => $trips->first()];

        return array_map(
            fn (Trip $trip) => "Este motorista está na viagem {$trip->name}, em {$trip->departure_at->format('d/m/Y')}, e precisa desta CNH.",
            array_filter($affected),
        );
    }

    /**
     * Ao aumentar a capacidade do veículo, quem vai dirigir precisa continuar com a CNH certa para ele.
     */
    public function capacityProblem(Vehicle $vehicle, int $capacity): ?string
    {
        if ($capacity <= $vehicle->capacity) {
            return null;
        }

        $trip = $vehicle->trips()->notArrived()->with('driver')->orderBy('departure_at')->get()
            ->first(fn (Trip $trip) => $trip->driver->canDrive($vehicle) && ! $trip->driver->license_category->canCarry($capacity));

        return $trip ? "O motorista da viagem {$trip->nameWithDate()} não tem CNH D ou E." : null;
    }
}
