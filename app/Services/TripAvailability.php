<?php

namespace App\Services;

use App\Enums\TripStatus;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Carbon\CarbonInterface;

/**
 * Diz se o veículo e o motorista podem fazer uma viagem neste horário.
 */
class TripAvailability
{
    /**
     * @param  Trip|null  $trip  A viagem que está sendo editada. No cadastro, não há nenhuma.
     */
    public function __construct(
        private CarbonInterface $departure,
        private CarbonInterface $arrival,
        private ?Trip $trip = null,
    ) {}

    /**
     * O motivo para o veículo não poder ser escolhido, ou null se ele está livre e tem lugar para quem já comprou.
     */
    public function vehicleProblem(int $vehicleId): ?string
    {
        if ($this->isAlreadySaved('vehicle_id', $vehicleId)) {
            return null;
        }

        return $this->seatsProblem(Vehicle::findOrFail($vehicleId))
            ?? $this->scheduleConflict('vehicle_id', $vehicleId, 'Este veículo');
    }

    /**
     * O motivo para o motorista não poder ser escolhido, ou null se ele está livre e com a CNH válida.
     */
    public function driverProblem(int $driverId): ?string
    {
        if ($this->isAlreadySaved('driver_id', $driverId)) {
            return null;
        }

        return $this->licenseProblem(Driver::findOrFail($driverId))
            ?? $this->scheduleConflict('driver_id', $driverId, 'Este motorista');
    }

    /**
     * Com o mesmo horário e a mesma escolha, uma viagem antiga pode ser concluída ou corrigida sem nova conferência.
     */
    private function isAlreadySaved(string $field, int $id): bool
    {
        return $this->trip
            && $this->trip->status !== TripStatus::Canceled
            && $this->trip->{$field} === $id
            && $this->trip->departure_at->eq($this->departure)
            && $this->trip->arrival_at->eq($this->arrival);
    }

    private function seatsProblem(Vehicle $vehicle): ?string
    {
        $sold = $this->trip?->soldSeats()->count() ?? 0;

        return $sold > $vehicle->capacity ? "Este veículo tem menos lugares do que os {$sold} já vendidos nesta viagem." : null;
    }

    private function licenseProblem(Driver $driver): ?string
    {
        if (! $driver->hasLicense()) {
            return 'Este motorista não tem CNH cadastrada.';
        }

        if ($driver->licenseIsValidOn($this->arrival)) {
            return null;
        }

        $verb = $driver->licenseIsValidOn(today()) ? 'vence' : 'venceu';

        return "A CNH deste motorista {$verb} em {$driver->license_expires_at->format('d/m/Y')}, antes do fim da viagem.";
    }

    private function scheduleConflict(string $field, int $id, string $subject): ?string
    {
        $other = Trip::query()
            ->occupying($this->departure, $this->arrival)
            ->where($field, $id)
            ->when($this->trip, fn ($query, $trip) => $query->whereKeyNot($trip->id))
            ->orderBy('departure_at')
            ->first();

        if (! $other) {
            return null;
        }

        return "{$subject} já está na viagem {$other->name}, de {$other->departure_at->format('d/m/Y H:i')} até {$other->arrival_at->format('d/m/Y H:i')}.";
    }
}
