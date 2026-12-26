<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_costs', function (Blueprint $table) {
            $table->id();

            // Uma viagem com custo não pode ser apagada, senão o dinheiro sumiria das contas do ano.
            $table->foreignId('trip_id')->index()->constrained()->restrictOnDelete();
            $table->string('type');
            $table->string('description')->nullable();
            $table->decimal('amount', 10, 2);
            $table->foreignId('creator_id')->index()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_costs');
    }
};
