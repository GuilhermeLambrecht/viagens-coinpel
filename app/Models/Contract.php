<?php

namespace App\Models;

use App\Enums\ContractStatus;
use App\Enums\TripStatus;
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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
        'discount',
        'cancellation_fee',
        'status',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'discount' => 0,
        'cancellation_fee' => 0,
        'status' => ContractStatus::Pending->value,
    ];

    /**
     * O que ainda não foi pago vai junto com o contrato. O que já foi recebido fica, e aí o banco não deixa apagar.
     */
    protected static function booted(): void
    {
        static::deleting(function (Contract $contract) {
            $contract->payments()->pending()->delete();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount' => 'decimal:2',
            'cancellation_fee' => 'decimal:2',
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
     * Do que vence primeiro ao último. O chaperone() entrega este contrato a cada pagamento, sem outra consulta.
     *
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->chaperone()->orderBy('due_date')->orderBy('id');
    }

    /**
     * O pagamento que vence primeiro, entre os que faltam.
     *
     * @return HasOne<Payment, $this>
     */
    public function nextPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->ofMany(['due_date' => 'min', 'id' => 'min'], fn (Builder $query) => $query->pending());
    }

    /**
     * O que foi devolvido ao cliente, se o contrato ou a viagem foi cancelada.
     *
     * @return HasOne<Refund, $this>
     */
    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class)->chaperone();
    }

    /**
     * O que uma lista precisa para mostrar quem está atrasado e quem tem dinheiro a receber de volta, sem outra consulta a cada linha.
     *
     * @param  Builder<Contract>  $query
     */
    public function scopeWithMoney(Builder $query): void
    {
        $query->with(['nextPayment', 'refund'])->withSum(['payments as received_amount' => fn (Builder $query) => $query->received()], 'amount');
    }

    /**
     * Um contrato ou uma viagem que foi cancelada não tem mais o que receber.
     */
    public function isCollectable(): bool
    {
        return $this->status === ContractStatus::Pending && $this->trip->status !== TripStatus::Canceled;
    }

    /**
     * Em uma lista de contratos, usar with(['trip', 'nextPayment']).
     */
    public function isLate(): bool
    {
        return $this->isCollectable() && $this->nextPayment?->isLate();
    }

    /**
     * Os mesmos contratos do isLate().
     *
     * @param  Builder<Contract>  $query
     */
    public function scopeLate(Builder $query): void
    {
        $query->where('status', ContractStatus::Pending)
            ->whereRelation('trip', 'status', '<>', TripStatus::Canceled)
            ->whereHas('payments', fn (Builder $query) => $query->pending()->where('due_date', '<', today()));
    }

    /**
     * O que o cliente já pagou. Em uma lista de contratos, usar withMoney().
     */
    public function receivedAmount(): string
    {
        $amount = match (true) {
            $this->hasAttribute('received_amount') => $this->received_amount,
            $this->relationLoaded('payments') => $this->payments->whereNotNull('received_at')->sum('amount'),
            default => $this->payments()->received()->sum('amount'),
        };

        return number_format((float) $amount, 2, '.', '');
    }

    /**
     * O que o cliente pagou, menos a multa de quem desistiu.
     */
    public function refundAmount(): string
    {
        return number_format((float) $this->receivedAmount() - (float) $this->cancellation_fee, 2, '.', '');
    }

    /**
     * O cliente não vai mais viajar, porque desistiu ou porque a agência cancelou a viagem.
     */
    public function isCalledOff(): bool
    {
        return $this->status === ContractStatus::Canceled || $this->trip->status === TripStatus::Canceled;
    }

    /**
     * Quem cancelou, o cliente ou a agência, muda só a multa. Nos dois casos, o que ele pagou precisa ser acertado.
     */
    public function isSettling(): bool
    {
        return $this->isCalledOff() && $this->receivedAmount() > 0;
    }

    public function isToRefund(): bool
    {
        return $this->isSettling() && ! $this->refund && $this->refundAmount() > 0;
    }

    /**
     * Os mesmos contratos do isToRefund().
     *
     * @param  Builder<Contract>  $query
     */
    public function scopeToRefund(Builder $query): void
    {
        $query->doesntHave('refund')
            ->where(fn (Builder $query) => $query->where('status', ContractStatus::Canceled)->orWhereRelation('trip', 'status', TripStatus::Canceled))
            ->whereRaw('(select sum(payments.amount) from payments where payments.contract_id = contracts.id and payments.received_at is not null) > contracts.cancellation_fee');
    }

    /**
     * A multa é de quem desiste. Quem ainda ia viajar quando a agência cancelou a viagem recebe tudo de volta.
     */
    public function canChargeFee(): bool
    {
        return $this->trip->status !== TripStatus::Canceled && ! $this->refund && $this->receivedAmount() > 0;
    }

    /**
     * Um erro na multa pode ser corrigido até o dinheiro ser devolvido, mesmo que depois a agência também cancele a viagem.
     */
    public function canChangeFee(): bool
    {
        return $this->status === ContractStatus::Canceled && ! $this->refund && ($this->cancellation_fee > 0 || $this->canChargeFee());
    }

    /**
     * Ninguém marca um contrato como pago: ele fica assim quando não falta receber nada.
     */
    public function updateStatus(): void
    {
        $this->update(['status' => $this->payments()->pending()->exists() ? ContractStatus::Pending : ContractStatus::Paid]);
    }

    /**
     * Em ordem alfabética, pelo nome do cliente.
     *
     * @param  Builder<Contract>  $query
     */
    public function scopeOrderByClient(Builder $query): void
    {
        $query->orderAlphabetically('(select name from clients where clients.id = contracts.client_id)')->orderBy('id');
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

    public function formattedDiscount(): ?string
    {
        return $this->formatPrice($this->discount);
    }

    public function formattedFee(): string
    {
        return $this->formatPrice($this->cancellation_fee);
    }

    public function formattedReceived(): string
    {
        return $this->formatPrice($this->receivedAmount());
    }

    public function formattedRefund(): string
    {
        return $this->formatPrice($this->refundAmount());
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
            'discount' => $this->loggedField('Desconto', $this->formattedDiscount()),
            'cancellation_fee' => $this->loggedField('Multa', $this->formattedFee()),
            'status' => $this->loggedField('Situação', $this->status->label()),
        ];
    }

    /**
     * @return list<string>
     */
    protected function searchableColumns(): array
    {
        return ["case when contracts.package_id is null then '".self::SINGLE_TICKET."' end"];
    }

    protected function searchableRelations(bool $hasNumber): array
    {
        return [
            'client' => ['name', ...$hasNumber ? Client::searchableCpf() : []],
            'trip' => ['name'],
            'package' => ['name'],
        ];
    }
}
