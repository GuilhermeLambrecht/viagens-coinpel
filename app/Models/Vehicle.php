<?php

namespace App\Models;

use App\Enums\Amenity;
use App\Enums\SeatType;
use App\Enums\VehicleType;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\Searchable;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory, LogsActivity, Searchable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'prefix',
        'name',
        'plate',
        'model',
        'chassis',
        'capacity',
        'type',
        'seat_type',
        'year',
        'amenities',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'amenities' => '[]',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => VehicleType::class,
            'seat_type' => SeatType::class,
            'amenities' => AsEnumCollection::of(Amenity::class),
        ];
    }

    /**
     * @return HasMany<Trip, $this>
     */
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    /**
     * A placa é salva sem hífen. O modelo antigo é exibido com ele (IVS-2622), e o Mercosul não usa (IVS2C22).
     */
    public function formattedPlate(): string
    {
        return preg_replace('/^([A-Z]{3})(\d{4})$/', '$1-$2', (string) $this->plate);
    }

    /**
     * Para a janela de exclusão, com o prefixo e a placa que aparecem na lista.
     */
    public function description(): string
    {
        return "{$this->name} (prefixo {$this->prefix}, placa {$this->formattedPlate()})";
    }

    public function activityName(): string
    {
        return "o veículo {$this->prefix}";
    }

    public function activityFields(): array
    {
        return [
            'prefix' => $this->loggedField('Prefixo', $this->prefix),
            'name' => $this->loggedField('Nome', $this->name),
            'plate' => $this->loggedField('Placa', $this->formattedPlate()),
            'model' => $this->loggedField('Modelo', $this->model),
            'chassis' => $this->loggedField('Chassi', $this->chassis),
            'capacity' => $this->loggedField('Capacidade', $this->capacity),
            'type' => $this->loggedField('Tipo', $this->type->label()),
            'seat_type' => $this->loggedField('Bancada', $this->seat_type->label()),
            'year' => $this->loggedField('Ano', $this->year),
            'amenities' => $this->loggedField('Comodidades', $this->amenities->map->label()->sort()->join(', ')),
        ];
    }

    /**
     * A placa aparece duas vezes para ser encontrada com ou sem o hífen.
     *
     * @return list<string>
     */
    protected function searchableColumns(): array
    {
        return ['prefix::text', 'name', 'model', 'chassis', 'plate', "left(plate, 3) || '-' || right(plate, 4)"];
    }
}
