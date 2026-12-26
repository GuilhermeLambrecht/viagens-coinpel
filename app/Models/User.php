<?php

namespace App\Models;

use App\Enums\ActivityAction;
use App\Enums\UserStatus;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\OrdersAlphabetically;
use App\Models\Concerns\Searchable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, LogsActivity, Notifiable, OrdersAlphabetically, Searchable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'must_change_password',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'must_change_password' => false,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Trocar a senha, bloquear ou deletar encerra também o acesso pela API.
     */
    protected static function booted(): void
    {
        static::updated(function (User $user) {
            if ($user->wasChanged(['password', 'blocked_at'])) {
                $user->tokens()->delete();
            }

            if ($user->wasChanged('blocked_at')) {
                Activity::logChange($user->isBlocked() ? ActivityAction::Blocked : ActivityAction::Unblocked, $user);
            }
        });

        static::deleted(fn (User $user) => $user->tokens()->delete());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'blocked_at' => 'datetime',
        ];
    }

    /**
     * O Postgres diferencia maiúsculas de minúsculas, então o e-mail é sempre salvo em minúsculas.
     */
    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value) => Str::lower($value));
    }

    /**
     * @return HasMany<Contract, $this>
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Contract::class, 'seller_id');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function receivedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'receiver_id');
    }

    /**
     * @return HasMany<Refund, $this>
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'refunder_id');
    }

    /**
     * @return HasMany<TripCost, $this>
     */
    public function costs(): HasMany
    {
        return $this->hasMany(TripCost::class, 'creator_id');
    }

    /**
     * O histórico do dinheiro não pode perder quem fez cada parte dele.
     */
    public function hasHandledMoney(): bool
    {
        return $this->sales()->exists() || $this->receivedPayments()->exists() || $this->refunds()->exists() || $this->costs()->exists();
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    /**
     * Quem já está bloqueado continua com a data em que saiu.
     */
    public function block(): void
    {
        $this->forceFill(['blocked_at' => $this->blocked_at ?? now()])->save();
    }

    public function unblock(): void
    {
        $this->forceFill(['blocked_at' => null])->save();
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeStatus(Builder $query, UserStatus $status): void
    {
        match ($status) {
            UserStatus::Active => $query->whereNull('blocked_at'),
            UserStatus::Blocked => $query->whereNotNull('blocked_at'),
        };
    }

    public function activityName(): string
    {
        return "o usuário {$this->name}";
    }

    public function activityFields(): array
    {
        return [
            'name' => $this->loggedField('Nome', $this->name),
            'email' => $this->personalField('E-mail'),
            'password' => $this->personalField('Senha'),
        ];
    }

    /**
     * @return list<string>
     */
    protected function searchableColumns(): array
    {
        return ['name', 'email'];
    }
}
