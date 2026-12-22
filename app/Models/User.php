<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
     * Busca por parte do nome ou do e-mail, sem diferenciar maiúsculas nem acentos.
     *
     * @param  Builder<User>  $query
     */
    public function scopeSearch(Builder $query, string $text): void
    {
        // Escapa os curingas do LIKE, para "_" e "%" serem buscados como texto.
        $term = '%'.addcslashes($text, '\\%_').'%';

        $query->where(fn (Builder $query) => $query
            ->whereRaw('unaccent(name) ILIKE unaccent(?)', [$term])
            ->orWhereRaw('email ILIKE ?', [$term]));
    }
}
