<?php

namespace App\Models;

use App\Enums\LicenseCategory;
use App\Enums\State;
use App\Models\Concerns\HasCpfAndPhone;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\OrdersAlphabetically;
use App\Models\Concerns\Searchable;
use Carbon\CarbonInterface;
use Database\Factories\DriverFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class Driver extends Model
{
    /** @use HasFactory<DriverFactory> */
    use HasCpfAndPhone, HasFactory, LogsActivity, OrdersAlphabetically, Searchable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'birth_date',
        'registration_number',
        'cpf',
        'rg',
        'zip_code',
        'street',
        'street_number',
        'city',
        'state',
        'email',
        'phone',
        'license_number',
        'license_category',
        'license_expires_at',
    ];

    protected static function booted(): void
    {
        static::deleted(function (Driver $driver) {
            if ($driver->photo_path) {
                Storage::delete($driver->photo_path);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'state' => State::class,
            'license_category' => LicenseCategory::class,
            'license_expires_at' => 'date',
        ];
    }

    /**
     * @return HasMany<Trip, $this>
     */
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    public function hasLicense(): bool
    {
        return $this->license_number !== null;
    }

    /**
     * A CNH ainda vale no próprio dia do vencimento.
     */
    public function licenseIsValidOn(CarbonInterface $date): bool
    {
        return $this->hasLicense() && $this->license_expires_at->toDateString() >= $date->toDateString();
    }

    /**
     * Para conferir a CNH na hora de escolher quem vai dirigir.
     */
    public function licenseSummary(): string
    {
        if (! $this->hasLicense()) {
            return 'Sem CNH cadastrada';
        }

        $validity = $this->licenseIsValidOn(today()) ? 'válida até' : 'vencida em';

        return "CNH {$this->license_category->value}, {$validity} {$this->license_expires_at->format('d/m/Y')}";
    }

    public function canDrive(Vehicle $vehicle): bool
    {
        return $this->license_category?->canCarry($vehicle->capacity) ?? false;
    }

    /**
     * A foto fica fora da pasta pública. O "v" muda junto com ela, para o navegador não mostrar a antiga.
     */
    public function photoUrl(): ?string
    {
        return $this->photo_path
            ? route('drivers.photo.show', ['driver' => $this, 'v' => substr(md5($this->photo_path), 0, 8)])
            : null;
    }

    /**
     * Salva o motorista com a foto nova e apaga a anterior.
     */
    public function replacePhoto(UploadedFile $photo): void
    {
        $previousPath = $this->photo_path;

        $this->forceFill(['photo_path' => $photo->store('drivers')])->save();

        if ($previousPath) {
            Storage::delete($previousPath);
        }
    }

    public function activityName(): string
    {
        return "o motorista {$this->name}";
    }

    public function activityFields(): array
    {
        return [
            'name' => $this->loggedField('Nome', $this->name),
            'birth_date' => $this->personalField('Data de nascimento'),
            'registration_number' => $this->personalField('Matrícula'),
            'cpf' => $this->personalField('CPF'),
            'rg' => $this->personalField('RG'),
            'zip_code' => $this->personalField('CEP'),
            'street' => $this->personalField('Logradouro'),
            'street_number' => $this->personalField('Número'),
            'city' => $this->personalField('Cidade'),
            'state' => $this->personalField('Estado'),
            'email' => $this->personalField('E-mail'),
            'phone' => $this->personalField('Telefone'),
            'license_number' => $this->personalField('Número da CNH'),
            'license_category' => $this->personalField('Categoria da CNH'),
            'license_expires_at' => $this->personalField('Validade da CNH'),
            'photo_path' => $this->personalField('Foto'),
        ];
    }

    /**
     * @return list<string>
     */
    protected function searchableColumns(): array
    {
        return ['name', 'email', 'registration_number'];
    }

    protected function searchableNumbers(): array
    {
        return self::searchableCpf();
    }
}
