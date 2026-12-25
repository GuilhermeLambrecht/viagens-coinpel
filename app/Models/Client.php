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

    /**
     * Para escolher um cliente em uma lista, já que o nome pode se repetir.
     *
     * @return array{id: int, name: string, cpf: string}
     */
    public function toOption(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'cpf' => $this->formattedCpf()];
    }

    public function activityName(): string
    {
        return "o cliente {$this->name}";
    }

    public function activityFields(): array
    {
        return [
            'name' => $this->loggedField('Nome', $this->name),
            'cpf' => $this->personalField('CPF'),
            'phone' => $this->personalField('Telefone'),
            'email' => $this->personalField('E-mail'),
            'city' => $this->personalField('Cidade'),
            'state' => $this->personalField('Estado'),
        ];
    }

    /**
     * @return list<string>
     */
    protected function searchableColumns(): array
    {
        return ['name', 'email'];
    }

    protected function searchableNumbers(): array
    {
        return [...self::searchableCpf(), ...$this->searchablePhone()];
    }
}
