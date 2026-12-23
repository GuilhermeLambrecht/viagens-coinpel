<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            // Sem chave estrangeira: o log continua dizendo quem fez, e em qual registro, mesmo depois que eles são deletados.
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name');
            $table->string('action', 20);
            $table->string('module', 20);
            $table->unsignedBigInteger('record_id')->nullable();
            $table->text('description');
            $table->text('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->index();

            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
