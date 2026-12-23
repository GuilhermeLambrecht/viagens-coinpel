<?php

namespace App\Models;

use App\Enums\State;
use App\Models\Concerns\HasCpfAndPhone;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\OrdersAlphabetically;
use App\Models\Concerns\Searchable;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasCpfAndPhone, HasFactory, LogsActivity, OrdersAlphabetically, Searchable;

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

    public function activityName(): string
    {
        return "o cliente {$this->name}";
    }

    public function activityFields(): array
    {
        return [
            'name' => ['Nome', $this->name],
            'cpf' => ['CPF'],
            'phone' => ['Telefone'],
            'email' => ['E-mail'],
            'city' => ['Cidade'],
            'state' => ['Estado'],
        ];
    }

    /**
     * @return list<string>
     */
    protected function searchableColumns(): array
    {
        return ['name', 'email', ...$this->searchableCpf(), ...$this->searchablePhone()];
    }
}
