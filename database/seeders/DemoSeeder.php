<?php

namespace Database\Seeders;

use App\Enums\Amenity;
use App\Enums\ContractStatus;
use App\Enums\LicenseCategory;
use App\Enums\PackageItem;
use App\Enums\SeatType;
use App\Enums\State;
use App\Enums\TripRule;
use App\Enums\TripStatus;
use App\Enums\VehicleType;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Driver;
use App\Models\Package;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonInterface;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Dados fictícios para conhecer o sistema: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    // Os exemplos não entram no log de atividade, porque ninguém os cadastrou pelo sistema.
    use WithoutModelEvents;

    public function run(): void
    {
        if (Client::exists() || Vehicle::exists() || Driver::exists() || Trip::exists()) {
            $this->command->warn('Nada foi criado, porque o sistema já tem cadastros.');

            return;
        }

        DB::transaction(function () {
            $this->createClients();
            $this->createVehicles();
            $this->createDrivers();
            $this->createTrips();
            $this->createPackages();
            $this->createContracts();
        });

        $this->command->info('Clientes, veículos, motoristas, viagens, pacotes e contratos de exemplo criados.');
    }

    private function createClients(): void
    {
        $this->client('Ana Paula Martins', '1991-03-14', '11122233396', '53999990001', 'ana.martins@example.com', 'Pelotas');
        $this->client('Bruno Silveira', '1987-08-02', '22233344405', '53999990002', 'bruno@example.com', 'Rio Grande');
        $this->client('Helena Duarte', '1984-05-27', '33344455508', '53999990003', 'familia.duarte@example.com', 'Pelotas');
        $this->client('Marcos Duarte', '2013-10-09', '44455566619', '53999990004', 'familia.duarte@example.com', 'Pelotas');
        $this->client('Rosa Teixeira', '1958-12-01', '55566677720', '5332250005', null, 'Canguçu');
        $this->client('Thiago Ávila', '1999-06-18', '66677788830', '48999990006', 'thiago@example.com', 'Florianópolis', State::SC);
    }

    private function createVehicles(): void
    {
        $this->vehicle(202, 'IVS2622', 'Marcopolo', 'Scania', 46, VehicleType::Coach, SeatType::SemiSleeper, 2021, Amenity::cases());
        $this->vehicle(203, 'JAB1C34', 'Comil', 'Volvo', 40, VehicleType::Coach, SeatType::Sleeper, 2024, Amenity::cases());
        $this->vehicle(204, 'ITX4871', 'Busscar', 'Mercedes-Benz', 38, VehicleType::CityBus, SeatType::Standard, 2016, [Amenity::AirConditioning]);
        $this->vehicle(310, 'IYZ9034', 'Volare', 'Agrale', 28, VehicleType::Minibus, SeatType::Executive, 2019, [Amenity::AirConditioning, Amenity::PowerOutlet]);
        $this->vehicle(115, 'JCD5E78', 'Sprinter', 'Mercedes-Benz', 15, VehicleType::Van, SeatType::Standard, 2022, [Amenity::Internet, Amenity::AirConditioning]);
    }

    private function createDrivers(): void
    {
        $this->driver('Carlos Vinícius', '1985-04-12', '12548795', '04824710006', 'carlos@example.com', LicenseCategory::D);
        $this->driver('João Pedro Alves', '1979-09-30', '12548796', '52998224725', 'joao@example.com', LicenseCategory::E);
        $this->driver('Amanda Ribeiro', '1991-01-25', '12548797', '11144477735', 'amanda@example.com', LicenseCategory::AD);
        $this->driver('Ricardo Nunes', '1988-07-08', '12548798', '12345678909', 'ricardo@example.com', LicenseCategory::D);
        $this->driver('Maria Antônia Souza', '1996-11-17', '12548799', '98765432100', 'maria@example.com', null);
    }

    /**
     * As datas partem de hoje, para sempre haver viagens passadas, futuras e uma no sino.
     */
    private function createTrips(): void
    {
        $day = fn (int $days, int $hour, int $minute = 0) => today()->addDays($days)->setTime($hour, $minute);
        $hour = fn (int $hours) => now()->addHours($hours)->startOfHour();

        $this->trip('Oktoberfest', TripRule::Tourism, 'Pelotas', 'Santa Cruz do Sul', $day(-70, 6, 30), 6, 120, 203, 'Carlos Vinícius', TripStatus::Completed);
        $this->trip('Prova FURG', TripRule::College, 'Pelotas', 'Rio Grande', $day(-20, 7), 1, 25, 115, 'Amanda Ribeiro', TripStatus::Completed);
        $this->trip('Serra Gaúcha', TripRule::Tourism, 'Pelotas', 'Bento Gonçalves', $day(-12, 6), 7, 150, 202, 'João Pedro Alves', TripStatus::Completed);
        $this->trip('Feira do Livro', TripRule::College, 'Pelotas', 'Porto Alegre', $day(-5, 8), 4, 60, 204, 'Ricardo Nunes', TripStatus::Canceled);
        $this->trip('Compras no Chuí', TripRule::Tourism, 'Pelotas', 'Chuí', $hour(-2), 5, 80, 310, 'João Pedro Alves');
        $this->trip('Prova FURG', TripRule::College, 'Pelotas', 'Rio Grande', $hour(6), 1, 25, 115, 'Amanda Ribeiro');
        $this->trip('Congresso UFRGS', TripRule::College, 'Pelotas', 'Porto Alegre', $day(3, 5), 4, 70, 204, 'Ricardo Nunes');
        $this->trip('ChocoFest', TripRule::Tourism, 'Pelotas', 'Gramado', $day(5, 15), 7, 40, 202, 'Carlos Vinícius');
        $this->trip('Praia do Cassino', TripRule::Tourism, 'Pelotas', 'Rio Grande', $day(8, 8), 1, 30, 310, 'Amanda Ribeiro');
        $this->trip('Beto Carrero', TripRule::Tourism, 'Pelotas', 'Balneário Camboriú', $day(14, 20), 12, 250, 203, 'João Pedro Alves');
        $this->trip('Missões', TripRule::Tourism, 'Pelotas', 'São Miguel das Missões', $day(21, 22), 9, 180.5, 202, 'Ricardo Nunes');
        $this->trip('Fenadoce', TripRule::Tourism, 'São Lourenço do Sul', 'Pelotas', $day(30, 9), 1, 35, 204, 'Carlos Vinícius', TripStatus::Canceled);

        // Viagens de meses anteriores, para as Estatísticas terem o que mostrar.
        $this->trip('Rota dos Vinhedos', TripRule::Tourism, 'Pelotas', 'Bento Gonçalves', $day(-100, 6), 7, 150, 202, 'Carlos Vinícius', TripStatus::Completed);
        $this->trip('Museu da PUCRS', TripRule::College, 'Pelotas', 'Porto Alegre', $day(-105, 7), 4, 60, 204, 'Ricardo Nunes', TripStatus::Completed);
        $this->trip('Canela', TripRule::Tourism, 'Pelotas', 'Canela', $day(-135, 6), 7, 140, 202, 'Carlos Vinícius', TripStatus::Completed);
        $this->trip('Estação do Taim', TripRule::College, 'Pelotas', 'Rio Grande', $day(-165, 8), 2, 30, 115, 'Amanda Ribeiro', TripStatus::Completed);
        $this->trip('Centro de Jaguarão', TripRule::Tourism, 'Pelotas', 'Jaguarão', $day(-200, 8), 3, 45, 202, 'Carlos Vinícius', TripStatus::Completed);
        $this->trip('Praia de Torres', TripRule::Tourism, 'Pelotas', 'Torres', $day(-290, 7), 7, 110, 203, 'João Pedro Alves', TripStatus::Completed);
    }

    private function createPackages(): void
    {
        $this->package('ChocoFest com hotel', 'ChocoFest', 390, [PackageItem::Lodging, PackageItem::Tickets]);
        $this->package('ChocoFest com ingresso', 'ChocoFest', 95, [PackageItem::Tickets]);
        $this->package('Beto Carrero completo', 'Beto Carrero', 890, PackageItem::cases());
        $this->package('Missões com guia', 'Missões', 420, [PackageItem::Lodging, PackageItem::Breakfast, PackageItem::Guide]);
        $this->package('Fenadoce com ingresso', 'Fenadoce', 60, [PackageItem::Tickets]);
    }

    private function createContracts(): void
    {
        $this->contract('Ana Paula Martins', 'ChocoFest', ContractStatus::Paid, 'ChocoFest com hotel');
        $this->contract('Bruno Silveira', 'ChocoFest', ContractStatus::Pending);
        $this->contract('Thiago Ávila', 'ChocoFest', ContractStatus::Paid, 'ChocoFest com ingresso');
        $this->contract('Helena Duarte', 'Beto Carrero', ContractStatus::Paid, 'Beto Carrero completo');
        $this->contract('Marcos Duarte', 'Beto Carrero', ContractStatus::Pending, 'Beto Carrero completo');
        $this->contract('Thiago Ávila', 'Missões', ContractStatus::Canceled, 'Missões com guia');
        $this->contract('Rosa Teixeira', 'Fenadoce', ContractStatus::Paid, 'Fenadoce com ingresso');
    }

    private function client(string $name, string $birthDate, string $cpf, string $phone, ?string $email, string $city, State $state = State::RS): void
    {
        Client::create(['name' => $name, 'birth_date' => $birthDate, 'cpf' => $cpf, 'phone' => $phone, 'email' => $email, 'city' => $city, 'state' => $state]);
    }

    /**
     * @param  list<Amenity>  $amenities
     */
    private function vehicle(int $prefix, string $plate, string $model, string $chassis, int $capacity, VehicleType $type, SeatType $seatType, int $year, array $amenities): void
    {
        Vehicle::create([
            'prefix' => $prefix,
            'name' => "{$model} {$prefix}",
            'plate' => $plate,
            'model' => $model,
            'chassis' => $chassis,
            'capacity' => $capacity,
            'type' => $type,
            'seat_type' => $seatType,
            'year' => $year,
            'amenities' => $amenities,
        ]);
    }

    private function driver(string $name, string $birthDate, string $registrationNumber, string $cpf, string $email, ?LicenseCategory $license): void
    {
        Driver::create([
            'name' => $name,
            'birth_date' => $birthDate,
            'registration_number' => $registrationNumber,
            'cpf' => $cpf,
            'rg' => "10{$registrationNumber}",
            'zip_code' => '96015190',
            'street' => 'Rua Exemplo',
            'street_number' => '100',
            'city' => 'Pelotas',
            'state' => State::RS,
            'email' => $email,
            'phone' => "539{$registrationNumber}",
            'license_number' => $license ? "000{$registrationNumber}" : null,
            'license_category' => $license,
            'license_expires_at' => $license ? now()->addYears(3)->endOfMonth() : null,
        ]);
    }

    private function trip(string $name, TripRule $rule, string $origin, string $destination, CarbonInterface $departure, int $hours, float $price, int $vehiclePrefix, string $driverName, TripStatus $status = TripStatus::InProgress): void
    {
        Trip::create([
            'name' => $name,
            'status' => $status,
            'rule' => $rule,
            'origin' => $origin,
            'destination' => $destination,
            'departure_at' => $departure,
            'arrival_at' => $departure->copy()->addHours($hours),
            'ticket_price' => $price,
            'vehicle_id' => Vehicle::where('prefix', $vehiclePrefix)->value('id'),
            'driver_id' => Driver::where('name', $driverName)->value('id'),
        ]);
    }

    /**
     * @param  list<PackageItem>  $items
     */
    private function package(string $name, string $tripName, float $price, array $items): void
    {
        Package::create([
            'name' => $name,
            'trip_id' => Trip::where('name', $tripName)->value('id'),
            'price' => $price,
            'items' => $items,
        ]);
    }

    /**
     * Sem pacote, é uma passagem avulsa. Quem vendeu é o primeiro administrador.
     */
    private function contract(string $clientName, string $tripName, ContractStatus $status, ?string $packageName = null): void
    {
        $trip = Trip::where('name', $tripName)->sole();
        $package = $packageName ? Package::where('name', $packageName)->sole() : null;

        Contract::create([
            'client_id' => Client::where('name', $clientName)->value('id'),
            'trip_id' => $trip->id,
            'package_id' => $package?->id,
            'seller_id' => User::min('id'),
            'price' => $package->price ?? $trip->ticket_price,
            'status' => $status,
        ]);
    }
}
