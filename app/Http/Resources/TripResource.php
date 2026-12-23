<?php

namespace App\Http\Resources;

use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Formato da viagem na API.
 *
 * @mixin Trip
 */
class TripResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            // O código é para outros sistemas, e o "label" é o texto mostrado na tela.
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'rule' => $this->rule->value,
            'rule_label' => $this->rule->label(),
            'origin' => $this->origin,
            'destination' => $this->destination,
            'departure_at' => $this->departure_at->toIso8601String(),
            'arrival_at' => $this->arrival_at->toIso8601String(),
            'ticket_price' => $this->ticket_price,
            'vehicle' => [
                'prefix' => $this->vehicle->prefix,
                'plate' => $this->vehicle->formattedPlate(),
                'type' => $this->vehicle->type->label(),
                'capacity' => $this->vehicle->capacity,
            ],
            'driver' => [
                'name' => $this->driver->name,
            ],
        ];
    }
}
