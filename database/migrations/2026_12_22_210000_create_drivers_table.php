<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('birth_date');
            $table->string('registration_number', 20)->unique();
            $table->char('cpf', 11)->unique();
            $table->string('rg', 20);

            $table->char('zip_code', 8);
            $table->string('street');
            $table->string('street_number', 10);
            $table->string('city');
            $table->char('state', 2);

            $table->string('email')->unique();
            $table->string('phone', 11);

            // CNH. Os três campos ficam vazios quando o motorista não tem.
            $table->char('license_number', 11)->nullable()->unique();
            $table->string('license_category', 2)->nullable();
            $table->date('license_expires_at')->nullable();

            $table->string('photo_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
