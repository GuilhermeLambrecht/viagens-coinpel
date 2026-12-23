<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * O que um pacote pode incluir além da passagem.
 */
enum PackageItem: string
{
    use HasOptions;

    case Lodging = 'lodging';
    case Breakfast = 'breakfast';
    case Meals = 'meals';
    case Tickets = 'tickets';
    case Guide = 'guide';
    case Insurance = 'insurance';

    public function label(): string
    {
        return match ($this) {
            self::Lodging => 'Hospedagem',
            self::Breakfast => 'Café da manhã',
            self::Meals => 'Refeições',
            self::Tickets => 'Ingressos',
            self::Guide => 'Guia de turismo',
            self::Insurance => 'Seguro viagem',
        };
    }

    /**
     * Componente em resources/views/components/icon.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Lodging => 'icon.bed',
            self::Breakfast => 'icon.coffee',
            self::Meals => 'icon.cutlery',
            self::Tickets => 'icon.ticket',
            self::Guide => 'icon.flag',
            self::Insurance => 'icon.shield',
        };
    }
}
