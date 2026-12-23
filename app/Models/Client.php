<?php

namespace App\Models;

use App\Enums\State;
use App\Models\Concerns\HasCpfAndPhone;
use App\Models\Concerns\OrdersAlphabetically;
use App\Models\Concerns\Searchable;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasCpfAndPhone, HasFactory, OrdersAlphabetically, Searchable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'cpf',
        'phone',
        'email',
        'city',
        'state',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['state' => State::class];
    }

    /**
     * @return HasMany<Contract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    /**
     * @return list<string>
     */
    protected function searchableColumns(): array
    {
        return ['name', 'email', ...$this->searchableCpf(), ...$this->searchablePhone()];
    }
}
