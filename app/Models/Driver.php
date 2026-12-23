<?php

namespace App\Models;

use App\Enums\LicenseCategory;
use App\Enums\State;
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
    use HasFactory, OrdersAlphabetically, Searchable;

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
     * O CPF é salvo só com números e exibido como 048.247.100-06.
     */
    public function formattedCpf(): string
    {
        return preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', (string) $this->cpf);
    }

    /**
     * O telefone é salvo só com números e exibido como (53) 984492078.
     */
    public function formattedPhone(): string
    {
        return preg_replace('/^(\d{2})(\d+)$/', '($1) $2', (string) $this->phone);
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
     * Salva a foto nova e apaga a anterior.
     */
    public function replacePhoto(UploadedFile $photo): void
    {
        $previousPath = $this->photo_path;

        $this->forceFill(['photo_path' => $photo->store('drivers')])->save();

        if ($previousPath) {
            Storage::delete($previousPath);
        }
    }

    /**
     * O CPF aparece duas vezes para ser encontrado com ou sem a pontuação.
     *
     * @return list<string>
     */
    protected function searchableColumns(): array
    {
        return ['name', 'email', 'registration_number', 'cpf', "regexp_replace(cpf, '(...)(...)(...)(..)', '\\1.\\2.\\3-\\4')"];
    }
}
