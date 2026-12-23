<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum TripStatus: string
{
    use HasOptions;

    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::InProgress => 'Em andamento',
            self::Completed => 'Concluída',
            self::Canceled => 'Cancelada',
        };
    }

    /**
     * Nome do grupo de viagens nas estatísticas.
     */
    public function pluralLabel(): string
    {
        return match ($this) {
            self::InProgress => 'Em andamento',
            self::Completed => 'Concluídas',
            self::Canceled => 'Canceladas',
        };
    }

    /**
     * Classe da cor de fundo no seletor de status.
     */
    public function color(): string
    {
        return match ($this) {
            self::InProgress => 'bg-warning',
            self::Completed => 'bg-success',
            self::Canceled => 'bg-danger',
        };
    }

    /**
     * Opções com texto e cor, para o seletor de status.
     *
     * @return array<string, array{label: string, color: string}>
     */
    public static function coloredOptions(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status) => [$status->value => ['label' => $status->label(), 'color' => $status->color()]])
            ->all();
    }
}
