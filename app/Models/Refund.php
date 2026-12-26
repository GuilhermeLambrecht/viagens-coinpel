<?php

namespace App\Models;

use App\Enums\ActivityAction;
use App\Enums\ContractStatus;
use App\Enums\PaymentMethod;
use App\Enums\TripStatus;
use App\Models\Concerns\FormatsPrice;
use App\Models\Concerns\LogsActivity;
use Database\Factories\RefundFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * O dinheiro devolvido a um cliente, porque ele desistiu ou porque a agência cancelou a viagem.
 */
class Refund extends Model
{
    /** @use HasFactory<RefundFactory> */
    use FormatsPrice, HasFactory, LogsActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
            'canceled_contract' => 'boolean',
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
     * Quem estava no sistema quando o dinheiro foi devolvido.
     *
     * @return BelongsTo<User, $this>
     */
    public function refunder(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Devolve tudo o que falta. Em uma viagem cancelada, o contrato é cancelado junto: se ela voltar, quem já recebeu o dinheiro não está mais nela.
     */
    public static function give(Contract $contract, PaymentMethod $method, User $refunder): self
    {
        return DB::transaction(function () use ($contract, $method, $refunder) {
            $refund = (new self)->forceFill([
                'amount' => $contract->refundAmount(),
                'method' => $method,
                'canceled_contract' => $contract->status !== ContractStatus::Canceled,
            ]);

            $refund->contract()->associate($contract);
            $refund->refunder()->associate($refunder);
            $refund->saveQuietly();

            Activity::logChange(ActivityAction::Refunded, $refund, $refund->receipt());
            $contract->update(['status' => ContractStatus::Canceled]);

            return $refund;
        });
    }

    /**
     * Para um reembolso marcado por engano. O log guarda o que foi desfeito.
     */
    public function undo(): void
    {
        DB::transaction(function () {
            Activity::logChange(ActivityAction::RefundUndone, $this, $this->receipt());
            $this->deleteQuietly();

            if ($this->canRestoreContract()) {
                $this->contract->updateStatus();
            }
        });
    }

    /**
     * Um contrato cancelado não volta, a não ser que ele só tenha sido cancelado por causa deste reembolso e a viagem ainda esteja cancelada.
     * Se ela voltou a ser vendida nesse meio-tempo, o lugar ou o próprio cliente podem já estar em outro contrato.
     */
    private function canRestoreContract(): bool
    {
        $trip = $this->contract->trip;

        return $this->canceled_contract
            && $trip->status === TripStatus::Canceled
            && $trip->seatsLeft() > 0
            && ! $trip->soldSeats()->where('client_id', $this->contract->client_id)->exists();
    }

    /**
     * Quando, como e por quem foi devolvido, como em "Devolvido em 28/12/2026, Pix, por Maria".
     */
    public function receipt(): string
    {
        return "Devolvido em {$this->created_at->format('d/m/Y')}, {$this->method->label()}, por {$this->refunder->name}";
    }

    public function formattedAmount(): string
    {
        return $this->formatPrice($this->amount);
    }

    public function activityName(): string
    {
        return "o reembolso de {$this->formattedAmount()} de {$this->contract->description()}";
    }

    /**
     * Um reembolso só é feito ou desfeito, e cada um tem o próprio registro no log.
     */
    public function activityFields(): array
    {
        return [];
    }
}
