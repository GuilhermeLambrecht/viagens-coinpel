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
        $seatsProblem = $this->isSaved('vehicle_id', $vehicleId) && $this->stillFits() ? null : $this->seatsProblem(Vehicle::findOrFail($vehicleId));

        return $seatsProblem ?? $this->scheduleConflict('vehicle_id', $vehicleId, 'Este veículo');
    }

    /**
     * O motivo para o motorista não poder ser escolhido, ou null se ele está livre e com a CNH certa para o veículo.
     *
     * @param  int|null  $vehicleId  Sem um veículo válido, a categoria da CNH ainda não é conferida.
     */
    public function driverProblem(int $driverId, ?int $vehicleId): ?string
    {
        // A CNH depende do veículo. Se só ele mudou, ela é conferida de novo.
        $vehicleIsSaved = $vehicleId === null || $this->isSaved('vehicle_id', $vehicleId);

        $licenseProblem = $this->isSaved('driver_id', $driverId) && $vehicleIsSaved && $this->stillFits()
            ? null
            : (new LicenseRules)->tripProblem(Driver::findOrFail($driverId), $vehicleId === null ? null : Vehicle::findOrFail($vehicleId), $this->arrival);

        return $licenseProblem ?? $this->scheduleConflict('driver_id', $driverId, 'Este motorista');
    }

    /**
     * Se a viagem já tinha este veículo ou motorista. Cancelada, ela não ocupava ninguém, então tudo é conferido de novo.
     */
    private function isSaved(string $field, int $id): bool
    {
        return $this->trip && $this->trip->status !== TripStatus::Canceled && $this->trip->{$field} === $id;
    }

    private function keepsSchedule(): bool
    {
        return $this->trip && $this->trip->departure_at->eq($this->departure) && $this->trip->arrival_at->eq($this->arrival);
    }

    /**
     * O que já estava salvo continua valendo. Depois da chegada, até com o horário corrigido: a CNH ou a capacidade podem não ser mais as do dia da viagem.
     */
    private function stillFits(): bool
    {
        return $this->keepsSchedule() || $this->arrival->isPast();
    }

    private function seatsProblem(Vehicle $vehicle): ?string
    {
        $sold = $this->trip?->soldSeats()->count() ?? 0;

        return $sold > $vehicle->capacity ? "Este veículo tem menos lugares do que os {$sold} já vendidos nesta viagem." : null;
    }

    private function scheduleConflict(string $field, int $id, string $subject): ?string
    {
        // Um conflito que já estava salvo não impede de corrigir os outros dados.
        if ($this->isSaved($field, $id) && $this->keepsSchedule()) {
            return null;
        }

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
