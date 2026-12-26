<?php

namespace App\Models;

use App\Enums\ContractStatus;
use App\Enums\TripRule;
use App\Enums\TripStatus;
use App\Models\Concerns\FiltersByPeriod;
use App\Models\Concerns\FormatsPrice;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\Searchable;
use Carbon\CarbonInterface;
use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Trip extends Model
{
    /** @use HasFactory<TripFactory> */
    use FiltersByPeriod, FormatsPrice, HasFactory, LogsActivity, Searchable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'status',
        'rule',
        'origin',
        'destination',
        'departure_at',
        'arrival_at',
        'ticket_price',
        'vehicle_id',
        'driver_id',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => TripStatus::InProgress->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TripStatus::class,
            'rule' => TripRule::class,
            'departure_at' => 'datetime',
            'arrival_at' => 'datetime',
            'ticket_price' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @return BelongsTo<Driver, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * @return HasMany<Package, $this>
     */
    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    /**
     * @return HasMany<Contract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    /**
     * Os contratos que ocupam um lugar no veículo. Cada um vale por uma pessoa, e o cancelado libera o lugar.
     *
     * @return HasMany<Contract, $this>
     */
    public function soldSeats(): HasMany
    {
        return $this->contracts()->whereNot('status', ContractStatus::Canceled);
    }

    /**
     * @return HasMany<TripCost, $this>
     */
    public function costs(): HasMany
    {
        return $this->hasMany(TripCost::class);
    }

    /**
     * Quem vai viajar, em ordem alfabética, com o que cada pessoa comprou.
     *
     * @return Collection<int, Contract>
     */
    public function passengerContracts(): Collection
    {
        return $this->soldSeats()->with(['client', 'trip', 'package'])->withMoney()->orderByClient()->get();
    }

    /**
     * Com quem a agência precisa falar depois de cancelar a viagem: quem ia viajar e quem já tinha pago e desistido.
     *
     * @return Collection<int, Contract>
     */
    public function contractsToSettle(): Collection
    {
        return $this->contracts()
            ->where(fn (Builder $query) => $query->whereNot('status', ContractStatus::Canceled)->orWhereHas('payments', fn (Builder $query) => $query->received()))
            ->with(['client', 'trip', 'package'])
            ->withMoney()
            ->orderByClient()
            ->get();
    }

    /**
     * As contas de uma viagem cancelada. O que foi pago, menos as multas e o que já voltou para os clientes, é o que falta devolver.
     *
     * @param  Collection<int, Contract>  $contracts  Os do contractsToSettle().
     * @return array<string, string>
     */
    public function settlement(Collection $contracts): array
    {
        return array_map($this->formatPrice(...), [
            'Já pago' => $contracts->sum(fn (Contract $contract) => (float) $contract->receivedAmount()),
            'Multas' => $contracts->sum('cancellation_fee'),
            'Já devolvido' => $contracts->sum('refund.amount'),
            'Falta devolver' => $contracts->sum(fn (Contract $contract) => $contract->isToRefund() ? (float) $contract->refundAmount() : 0),
        ]);
    }

    /**
     * Os pagamentos de quem vai viajar. O que foi pago em um contrato cancelado não entra.
     *
     * @return HasManyThrough<Payment, Contract, $this>
     */
    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, Contract::class)->whereNot('contracts.status', ContractStatus::Canceled);
    }

    /**
     * @return HasManyThrough<Refund, Contract, $this>
     */
    public function refunds(): HasManyThrough
    {
        return $this->hasManyThrough(Refund::class, Contract::class);
    }

    public function hasRefundsToGive(): bool
    {
        return $this->contracts()->toRefund()->exists();
    }

    public function formattedReceived(): string
    {
        return $this->formatPrice($this->payments()->received()->sum('amount'));
    }

    public function formattedToReceive(): string
    {
        return $this->formatPrice($this->payments()->pending()->sum('amount'));
    }

    /**
     * O que o TripBalance precisa para fazer as contas, em uma consulta só para todas as viagens.
     *
     * @param  Builder<Trip>  $query
     */
    public function scopeWithBalance(Builder $query): void
    {
        $query->withSum(['payments as paid_amount' => fn (Builder $query) => $query->received()], 'amount')
            ->withSum(['payments as pending_amount' => fn (Builder $query) => $query->pending()], 'amount')
            ->withSum('contracts as fees_amount', 'cancellation_fee')
            ->withSum('costs as costs_amount', 'amount');
    }

    /**
     * @return HasManyThrough<Payment, Contract, $this>
     */
    public function paymentsDueAfter(CarbonInterface $departure): HasManyThrough
    {
        return $this->payments()->pending()->where('due_date', '>', $departure->toDateString());
    }

    /**
     * Ninguém viaja devendo: se a viagem passa a sair antes, o que venceria depois passa a vencer no dia da saída.
     *
     * @return int Quantos pagamentos mudaram.
     */
    public function bringPaymentsForward(): int
    {
        if ($this->status === TripStatus::Canceled) {
            return 0;
        }

        return $this->paymentsDueAfter($this->departure_at)
            ->with(['contract.client', 'contract.trip'])
            ->get()
            ->each(fn (Payment $payment) => $payment->update(['due_date' => $this->departure_at->toDateString()]))
            ->count();
    }

    /**
     * Em uma lista de viagens, usar withCount('soldSeats') para contar todas de uma vez.
     */
    public function seatsLeft(): int
    {
        return max(0, $this->vehicle->capacity - ($this->sold_seats_count ?? $this->soldSeats()->count()));
    }

    /**
     * Em uma lista de viagens, vale o mesmo cuidado do seatsLeft().
     */
    public function isForSale(): bool
    {
        return $this->status === TripStatus::InProgress && $this->departure_at->gte(now()) && $this->seatsLeft() > 0;
    }

    /**
     * Uma viagem nova com os mesmos dados, ainda não salva. A data fica para quem está cadastrando escolher.
     */
    public function copy(): self
    {
        return new self($this->only(['name', 'rule', 'origin', 'destination', 'ticket_price', 'vehicle_id', 'driver_id']));
    }

    /**
     * Viagens que ainda vão acontecer.
     *
     * @param  Builder<Trip>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('status', TripStatus::InProgress)->where('departure_at', '>=', now());
    }

    /**
     * Viagens que ainda vão acontecer e saem nas próximas 24 horas.
     *
     * @param  Builder<Trip>  $query
     */
    public function scopeLeavingSoon(Builder $query): void
    {
        $query->upcoming()->where('departure_at', '<=', now()->addDay());
    }

    /**
     * Viagens que já chegaram, mas ninguém concluiu.
     *
     * @param  Builder<Trip>  $query
     */
    public function scopeWaitingCompletion(Builder $query): void
    {
        $query->where('status', TripStatus::InProgress)->where('arrival_at', '<=', now());
    }

    /**
     * Viagens que ainda precisam do veículo e do motorista: as marcadas e as que estão na estrada.
     *
     * @param  Builder<Trip>  $query
     */
    public function scopeNotArrived(Builder $query): void
    {
        $query->notCanceled()->where('arrival_at', '>', now());
    }

    /**
     * Viagens que ocupam o veículo e o motorista neste período. Uma pode sair no mesmo minuto em que a outra chega.
     *
     * @param  Builder<Trip>  $query
     */
    public function scopeOccupying(Builder $query, CarbonInterface $departure, CarbonInterface $arrival): void
    {
        $query->notCanceled()
            ->where('departure_at', '<', $arrival)
            ->where('arrival_at', '>', $departure);
    }

    /**
     * Viagens que saem neste ano.
     *
     * @param  Builder<Trip>  $query
     */
    public function scopeDepartingIn(Builder $query, int $year): void
    {
        $query->where('departure_at', '>=', "{$year}-01-01")->where('departure_at', '<', ($year + 1).'-01-01');
    }

    /**
     * @param  Builder<Trip>  $query
     */
    public function scopeNotCanceled(Builder $query): void
    {
        $query->whereNot('status', TripStatus::Canceled);
    }

    /**
     * As que ainda não chegaram, da mais próxima para a mais distante. Depois as outras, da mais nova para a mais antiga.
     *
     * @param  Builder<Trip>  $query
     */
    public function scopeNextFirst(Builder $query): void
    {
        // Nas outras o resultado é nulo, e o Postgres deixa os nulos no fim.
        $query->orderByRaw('case when status <> ? and arrival_at > ? then departure_at end', [TripStatus::Canceled->value, now()])->latestFirst();
    }

    /**
     * Da saída mais nova para a mais antiga.
     *
     * @param  Builder<Trip>  $query
     */
    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc('departure_at')->orderByDesc('id');
    }

    /**
     * Para não confundir duas viagens de mesmo nome no mesmo dia, uma com outro horário ou outro veículo.
     */
    public function fullName(): string
    {
        return "{$this->name} - {$this->departure_at->format('d/m/Y H:i')}, veículo {$this->vehicle->prefix}";
    }

    /**
     * Para citar uma viagem em uma mensagem ou no log, já que o nome pode se repetir.
     */
    public function nameWithDate(): string
    {
        return "{$this->name} - {$this->departure_at->format('d/m/Y')}";
    }

    /**
     * Para a janela de exclusão, com o que diferencia uma viagem de outra de mesmo nome.
     */
    public function description(): string
    {
        return "{$this->name} (para {$this->destination}, em {$this->departure_at->format('d/m/Y')})";
    }

    public function formattedTicketPrice(): ?string
    {
        return $this->formatPrice($this->ticket_price);
    }

    public function activityName(): string
    {
        return "a viagem {$this->nameWithDate()}";
    }

    public function activityFields(): array
    {
        return [
            'name' => $this->loggedField('Nome', $this->name),
            'status' => $this->loggedField('Status', $this->status->label()),
            'rule' => $this->loggedField('Regra', $this->rule->label()),
            'origin' => $this->loggedField('Origem', $this->origin),
            'destination' => $this->loggedField('Destino', $this->destination),
            'departure_at' => $this->loggedField('Saída', $this->departure_at->format('d/m/Y H:i')),
            'arrival_at' => $this->loggedField('Chegada', $this->arrival_at->format('d/m/Y H:i')),
            'ticket_price' => $this->loggedField('Passagem avulsa', $this->formattedTicketPrice()),
            'vehicle_id' => $this->loggedField('Veículo', $this->vehicle->prefix),
            'driver_id' => $this->loggedField('Motorista', $this->driver->name),
        ];
    }

    /**
     * @return list<string>
     */
    protected function searchableColumns(): array
    {
        return [
            'name',
            'origin',
            'destination',
            '(select prefix::text from vehicles where vehicles.id = trips.vehicle_id)',
            '(select drivers.name from drivers where drivers.id = trips.driver_id)',
        ];
    }
}
