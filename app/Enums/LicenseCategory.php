<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Categorias da CNH.
 */
enum LicenseCategory: string
{
    use HasOptions;

    /**
     * Acima disso, sem contar o motorista, o Código de Trânsito exige a categoria D ou E (artigo 143).
     */
    private const PASSENGERS_IN_A_CAR = 8;

    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';
    case E = 'E';
    case AB = 'AB';
    case AC = 'AC';
    case AD = 'AD';
    case AE = 'AE';

    public function label(): string
    {
        return "Categoria {$this->value}";
    }

    public function allowsBus(): bool
    {
        return in_array($this, [self::D, self::E, self::AD, self::AE], true);
    }

    public function canCarry(int $passengers): bool
    {
        return $this->allowsBus() || ($this !== self::A && $passengers <= self::PASSENGERS_IN_A_CAR);
    }
}
