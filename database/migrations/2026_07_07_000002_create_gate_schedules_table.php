<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gate_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('portaria_external_id');
            $table->string('name');
            $table->time('start_time');
            $table->time('end_time');
            $table->json('weekdays');            // ISO: [1..7], seg=1 ... dom=7
            $table->boolean('active')->default(true);
            $table->date('last_opened_on')->nullable();
            $table->date('last_closed_on')->nullable();
            $table->timestamps();

            $table->index(['portaria_external_id', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gate_schedules');
    }
};
