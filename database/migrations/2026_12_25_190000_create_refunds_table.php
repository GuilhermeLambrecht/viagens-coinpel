<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();

            // Um por contrato: o banco não deixa devolver duas vezes.
            $table->foreignId('contract_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('method');
            $table->foreignId('refunder_id')->index()->constrained('users')->restrictOnDelete();

            // Se o contrato ainda valia e foi cancelado junto. Ao desfazer, ele pode voltar a valer.
            $table->boolean('canceled_contract');
            $table->timestamps();
        });

        Schema::table('contracts', function (Blueprint $table) {
            // O que a agência não devolve quando o cliente desiste.
            $table->decimal('cancellation_fee', 10, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->dropColumn('cancellation_fee');
        });

        Schema::dropIfExists('refunds');
    }
};
