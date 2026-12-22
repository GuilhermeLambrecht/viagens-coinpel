<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['admin' => ['name' => 'Administrador', 'email' => 'Admin@example.com', 'password' => 'provisoria']]);
    }

    public function test_it_creates_an_administrator_who_must_change_the_password(): void
    {
        $this->seed(AdminUserSeeder::class);

        $admin = User::sole();
        $this->assertSame('admin@example.com', $admin->email);
        $this->assertTrue($admin->must_change_password);
        $this->assertTrue(Hash::check('provisoria', $admin->password));
    }

    public function test_running_again_keeps_the_password_already_chosen(): void
    {
        $this->seed(AdminUserSeeder::class);
        User::sole()->update(['password' => 'escolhida-por-mim', 'must_change_password' => false]);

        $this->seed(AdminUserSeeder::class);

        $this->assertTrue(Hash::check('escolhida-por-mim', User::sole()->password));
        $this->assertFalse(User::sole()->must_change_password);
    }

    public function test_it_explains_what_is_missing_in_the_env_file(): void
    {
        config(['admin.password' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_PASSWORD');

        $this->seed(AdminUserSeeder::class);
    }
}
