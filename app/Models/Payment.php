<?php

namespace App\Models;

use App\Enums\ActivityAction;
use App\Enums\ContractStatus;
use App\Enums\PaymentMethod;
use App\Models\Concerns\FormatsPrice;
use App\Models\Concerns\LogsActivity;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Uma parte do valor de um contrato: a entrada ou uma parcela. Os pagamentos de um contrato somam sempre o valor dele.
 */
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use FormatsPrice, HasFactory, LogsActivity;

    /** Aparece quando algo mudou com a página ainda aberta. */
    public const NOT_COLLECTABLE = 'Este pagamento já foi recebido, ou houve um cancelamento. Confira o contrato e a viagem.';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'contract_id',
        'amount',
        'due_date',
    ];

    /**
     * Assim, quem está com o contrato aberto fica sabendo que um pagamento mudou antes de salvar.
     *
     * @var list<string>
     */
    protected $touches = ['contract'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date:Y-m-d',
            'received_at' => 'datetime',
            'method' => PaymentMethod::class,
        ];
    }

    /**
     * @return BelongsTo<Contract, $this>
     */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    /**
     * Quem estava no sistema quando o pagamento foi recebido.
     *
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<Payment>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('received_at');
    }

    /**
     * @param  Builder<Payment>  $query
     */
    public function scopeReceived(Builder $query): void
    {
        $query->whereNotNull('received_at');
    }

    public function isReceived(): bool
    {
        return $this->received_at !== null;
    }

    public function isCollectable(): bool
    {
        return ! $this->isReceived() && $this->contract->isCollectable();
    }

    /**
     * Um contrato cancelado é definitivo, e o que foi pago nele também.
     */
    public function canUndoReceipt(): bool
    {
        return $this->isReceived() && $this->contract->status !== ContractStatus::Canceled;
    }

    public function isLate(): bool
    {
        return ! $this->isReceived() && $this->due_date->isBefore(today());
    }

    public function receive(PaymentMethod $method, User $receiver): void
    {
        $this->forceFill(['method' => $method, 'received_at' => now()])->receiver()->associate($receiver);

        $this->saveReceipt(ActivityAction::Received, $this->receipt());
    }

    /**
     * Para um recebimento marcado por engano. O log guarda o que foi desfeito.
     */
    public function undoReceipt(): void
    {
        $receipt = $this->receipt();

        $this->forceFill(['method' => null, 'received_at' => null])->receiver()->dissociate();

        $this->saveReceipt(ActivityAction::ReceiptUndone, $receipt);

        // Enquanto ele estava como recebido, a viagem pode ter passado a sair antes.
        $this->contract->trip->bringPaymentsForward();
    }

    private function saveReceipt(ActivityAction $action, string $receipt): void
    {
        DB::transaction(function () use ($action, $receipt) {
            $this->save();
            Activity::logChange($action, $this, $receipt);
            $this->contract->updateStatus();
        });
    }

    /**
     * Quando, como e por quem foi recebido, como em "Recebido em 28/12/2026, Pix, por Maria".
     */
    public function receipt(): string
    {
        return collect([
            "Recebido em {$this->received_at->format('d/m/Y')}",
            $this->method?->label(),
            $this->receiver ? "por {$this->receiver->name}" : null,
        ])->filter()->join(', ');
    }

    public function formattedAmount(): string
    {
        return $this->formatPrice($this->amount);
    }

    public function activityName(): string
    {
        return "o pagamento de {$this->formattedAmount()} de {$this->contract->description()}";
    }

    /**
     * O valor e o contrato nunca mudam, e já estão no nome.
     */
    public function activityFields(): array
    {
        return ['due_date' => $this->loggedField('Vencimento', $this->due_date->format('d/m/Y'))];
    }
}
