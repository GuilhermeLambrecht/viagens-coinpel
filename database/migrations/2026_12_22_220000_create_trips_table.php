<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('status');
            $table->string('rule');
            $table->string('origin');
            $table->string('destination');
            $table->dateTime('departure_at')->index();
            $table->dateTime('arrival_at');
            $table->decimal('ticket_price', 10, 2);

            // Veículo e motorista com viagem não podem ser apagados.
            $table->foreignId('vehicle_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('driver_id')->index()->constrained()->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
