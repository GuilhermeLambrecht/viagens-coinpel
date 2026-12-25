<?php

namespace App\Models;

use App\Enums\ContractStatus;
use App\Models\Concerns\FormatsPrice;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\OrdersAlphabetically;
use App\Models\Concerns\OrdersByTrip;
use App\Models\Concerns\Searchable;
use Database\Factories\ContractFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A venda de um lugar em uma viagem para um cliente, por passagem avulsa ou por pacote.
 */
class Contract extends Model
{
    /** @use HasFactory<ContractFactory> */
    use FormatsPrice, HasFactory, LogsActivity, OrdersAlphabetically, OrdersByTrip, Searchable;

    /** Como aparece a compra sem pacote. */
    public const SINGLE_TICKET = 'Passagem avulsa';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'client_id',
        'trip_id',
        'package_id',
        'seller_id',
        'price',
        'status',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ContractStatus::Pending->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'status' => ContractStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Trip, $this>
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /**
     * Na passagem avulsa, não há pacote.
     *
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Quem estava no sistema na hora da venda. Os contratos mais antigos não têm.
     *
     * @return BelongsTo<User, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Em ordem alfabética, pelo nome do cliente.
     *
     * @param  Builder<Contract>  $query
     */
    public function scopeOrderByClient(Builder $query): void
    {
        $query->orderAlphabetically($this->clientColumn('name'))->orderBy('id');
    }

    public function sellerName(): string
    {
        return $this->seller->name ?? 'Não informado';
    }

    public function purchaseName(): string
    {
        return $this->package->name ?? self::SINGLE_TICKET;
    }

    /**
     * Um contrato não tem nome próprio, então a janela de exclusão mostra de quem ele é e para onde.
     */
    public function description(): string
    {
        return "{$this->client->name} na viagem {$this->trip->name}";
    }

    public function formattedPrice(): ?string
    {
        return $this->formatPrice($this->price);
    }

    public function activityName(): string
    {
        return "o contrato de {$this->description()}";
    }

    public function activityFields(): array
    {
        return [
            'client_id' => $this->loggedField('Cliente', $this->client->name),
            'trip_id' => $this->loggedField('Viagem', $this->trip->fullName()),
            'package_id' => $this->loggedField('Compra', $this->purchaseName()),
            'seller_id' => $this->loggedField('Vendido por', $this->sellerName()),
            'price' => $this->loggedField('Valor', $this->formattedPrice()),
            'status' => $this->loggedField('Situação', $this->status->label()),
        ];
    }

    /**
     * @return list<string>
     */
    protected function searchableColumns(): array
    {
        return [
            $this->clientColumn('name'),
            '(select trips.name from trips where trips.id = contracts.trip_id)',
            "coalesce((select packages.name from packages where packages.id = contracts.package_id), '".self::SINGLE_TICKET."')",
        ];
    }

    protected function searchableNumbers(): array
    {
        return array_map($this->clientColumn(...), Client::searchableCpf());
    }

    private function clientColumn(string $column): string
    {
        return "(select {$column} from clients where clients.id = contracts.client_id)";
    }
}
