<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();

            // Cliente, viagem e pacote com contrato não podem ser apagados.
            $table->foreignId('client_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('trip_id')->index()->constrained()->restrictOnDelete();

            // Vazio na passagem avulsa.
            $table->foreignId('package_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->decimal('price', 10, 2);
            $table->string('status');
            $table->timestamps();
        });

        // Cada cliente tem só um contrato por viagem. Os cancelados não contam.
        DB::statement("CREATE UNIQUE INDEX contracts_client_trip_unique ON contracts (client_id, trip_id) WHERE status <> 'canceled'");
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
