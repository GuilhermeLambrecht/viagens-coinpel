<?php

namespace App\Models;

use App\Enums\CostType;
use App\Models\Concerns\FormatsPrice;
use App\Models\Concerns\LogsActivity;
use Database\Factories\TripCostFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * O que a agência gastou para uma viagem acontecer.
 */
class TripCost extends Model
{
    /** @use HasFactory<TripCostFactory> */
    use FormatsPrice, HasFactory, LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'type',
        'description',
        'amount',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CostType::class,
            'amount' => 'decimal:2',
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
     * Quem estava no sistema quando o custo foi cadastrado.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Um custo não tem nome próprio, então ele é citado como "R$ 800,00 com Combustível". Em "Outros", só a descrição diz o que foi.
     */
    public function summary(): string
    {
        $purpose = $this->type === CostType::Other ? $this->description : $this->type->label();

        return "{$this->formattedAmount()} com {$purpose}";
    }

    public function formattedAmount(): ?string
    {
        return $this->formatPrice($this->amount);
    }

    public function activityName(): string
    {
        return "o custo de {$this->summary()} na viagem {$this->trip->nameWithDate()}";
    }

    public function activityFields(): array
    {
        return [
            'type' => $this->loggedField('Tipo', $this->type->label()),
            'description' => $this->loggedField('Descrição', $this->description),
            'amount' => $this->loggedField('Valor', $this->formattedAmount()),
        ];
    }
}
