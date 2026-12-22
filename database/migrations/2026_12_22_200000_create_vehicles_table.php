<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('prefix')->unique();
            $table->string('name');
            $table->char('plate', 7)->unique();
            $table->string('model');
            $table->string('chassis');
            $table->unsignedSmallInteger('capacity');
            $table->string('type');
            $table->string('seat_type');
            $table->unsignedSmallInteger('year');
            $table->jsonb('amenities')->default('[]');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
