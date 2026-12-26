<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Parte do sistema em que a atividade aconteceu. O valor é o nome da tabela, menos no acesso, que não tem uma.
 */
enum ActivityModule: string
{
    use HasOptions;

    case Access = 'access';
    case Clients = 'clients';
    case Contracts = 'contracts';
    case Costs = 'trip_costs';
    case Drivers = 'drivers';
    case Packages = 'packages';
    case Payments = 'payments';
    case Refunds = 'refunds';
    case Users = 'users';
    case Vehicles = 'vehicles';
    case Trips = 'trips';

    public function label(): string
    {
        return match ($this) {
            self::Access => 'Acesso ao sistema',
            self::Clients => 'Clientes',
            self::Contracts => 'Contratos',
            self::Costs => 'Custos',
            self::Drivers => 'Motoristas',
            self::Packages => 'Pacotes',
            self::Payments => 'Pagamentos',
            self::Refunds => 'Reembolsos',
            self::Users => 'Usuários',
            self::Vehicles => 'Veículos',
            self::Trips => 'Viagens',
        };
    }
}
