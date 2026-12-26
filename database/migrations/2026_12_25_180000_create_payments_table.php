<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // Para apagar um contrato, os pagamentos dele saem antes, e o sistema nunca apaga um que já foi recebido.
            $table->foreignId('contract_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->date('due_date');

            // Vazios até o pagamento ser recebido. Nos recebidos antes desta tabela, não se sabe a forma nem quem recebeu.
            $table->timestamp('received_at')->nullable();
            $table->string('method')->nullable();
            $table->foreignId('receiver_id')->nullable()->index()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['contract_id', 'due_date']);
        });

        Schema::table('contracts', function (Blueprint $table) {
            // O que já foi tirado do preço. A coluna "price" continua sendo o que o cliente paga.
            $table->decimal('discount', 10, 2)->default(0);
        });

        // Cada contrato que já existe ganha um pagamento só. O pago foi recebido na última mudança dele, e o pendente vence no dia da saída.
        DB::statement(<<<'SQL'
            INSERT INTO payments (contract_id, amount, due_date, received_at, created_at, updated_at)
            SELECT contracts.id, contracts.price, trips.departure_at::date, CASE WHEN contracts.status = 'paid' THEN COALESCE(contracts.updated_at, now()) END, contracts.created_at, contracts.updated_at
            FROM contracts JOIN trips ON trips.id = contracts.trip_id
            WHERE contracts.status <> 'canceled' AND contracts.price > 0
        SQL);

        // Sem nada a receber, o contrato está pago.
        DB::table('contracts')->where('status', 'pending')->where('price', 0)->update(['status' => 'paid']);
    }

    public function down(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->dropColumn('discount');
        });

        Schema::dropIfExists('payments');
    }
};
