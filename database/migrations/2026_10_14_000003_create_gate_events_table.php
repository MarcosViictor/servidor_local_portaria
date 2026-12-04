<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Eventos do servidor central em que o relé desta portaria fica desativado.
        Schema::create('gate_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_id')->unique(); // id do vínculo de evento no servidor central
            $table->string('name');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('removed')->default(false);
            $table->timestamp('synced_at')->nullable();
            // Controle local do agendamento (nunca vem do servidor central): o que já foi aplicado no Pico.
            $table->dateTime('applied_start_at')->nullable();
            $table->dateTime('applied_end_at')->nullable();
            $table->timestamps();

            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gate_events');
    }
};
