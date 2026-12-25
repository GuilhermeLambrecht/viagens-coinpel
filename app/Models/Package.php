<?php

namespace App\Models;

use App\Enums\PackageItem;
use App\Models\Concerns\FormatsPrice;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\OrdersAlphabetically;
use App\Models\Concerns\OrdersByTrip;
use App\Models\Concerns\Searchable;
use Database\Factories\PackageFactory;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Uma viagem com itens inclusos e valor fechado por pessoa.
 */
class Package extends Model
{
    /** @use HasFactory<PackageFactory> */
    use FormatsPrice, HasFactory, LogsActivity, OrdersAlphabetically, OrdersByTrip, Searchable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'trip_id',
        'price',
        'items',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'items' => '[]',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'items' => AsEnumCollection::of(PackageItem::class),
        ];
    }

    /**
     * @return BelongsTo<Trip, $this>
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /**
     * @return HasMany<Contract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function formattedPrice(): ?string
    {
        return $this->formatPrice($this->price);
    }

    public function activityName(): string
    {
        return "o pacote {$this->name}";
    }

    public function activityFields(): array
    {
        return [
            'name' => $this->loggedField('Nome', $this->name),
            'trip_id' => $this->loggedField('Viagem', $this->trip->fullName()),
            'price' => $this->loggedField('Valor', $this->formattedPrice()),
            'items' => $this->loggedField('Itens inclusos', $this->items->map->label()->sort()->join(', ')),
        ];
    }

    /**
     * @return list<string>
     */
    protected function searchableColumns(): array
    {
        return [
            'name',
            '(select trips.name from trips where trips.id = packages.trip_id)',
            '(select destination from trips where trips.id = packages.trip_id)',
        ];
    }
}
