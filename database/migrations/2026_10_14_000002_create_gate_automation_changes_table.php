<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Quem ligou/desligou a automação do relé no Pico, e quando.
        Schema::create('gate_automation_changes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('portaria_external_id');
            $table->boolean('enabled');
            // manual (botão) ou evento (agendamento por evento do servidor central).
            $table->string('source')->default('manual');
            $table->string('operator');
            $table->timestamps();

            $table->index(['portaria_external_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gate_automation_changes');
    }
};
