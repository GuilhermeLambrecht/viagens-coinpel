<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Cria o primeiro administrador com senha provisória. Se ele já existe, nada muda.
     */
    public function run(): void
    {
        throw_unless(
            config('admin.email') && config('admin.password'),
            RuntimeException::class,
            'Defina ADMIN_EMAIL e ADMIN_PASSWORD no arquivo .env.',
        );

        User::firstOrCreate(
            ['email' => Str::lower(config('admin.email'))],
            [
                'name' => config('admin.name'),
                'password' => config('admin.password'),
                'must_change_password' => true,
            ],
        );
    }
}
