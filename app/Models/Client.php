<?php

namespace App\Models;

use App\Enums\State;
use App\Models\Concerns\HasCpfAndPhone;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\OrdersAlphabetically;
use App\Models\Concerns\Searchable;
use Carbon\CarbonInterface;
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
        'birth_date',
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
        return [
            'birth_date' => 'date:Y-m-d',
            'state' => State::class,
        ];
    }

    /**
     * @return HasMany<Contract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    /**
     * Se a pessoa ainda não tem 18 anos neste dia. Sem a data de nascimento, não dá para saber, e a tela mostra que ela falta.
     */
    public function isMinorOn(CarbonInterface $date): bool
    {
        return $this->birth_date !== null && $this->birth_date->copy()->addYears(18)->toDateString() > $date->toDateString();
    }

    public function formattedBirthDate(): string
    {
        return $this->birth_date?->format('d/m/Y') ?? 'Não informado';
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
            'birth_date' => $this->personalField('Data de nascimento'),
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
