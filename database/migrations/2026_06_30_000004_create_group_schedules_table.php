<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_id')->unique();
            $table->unsignedBigInteger('group_external_id');
            $table->string('weekday');
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['group_external_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_schedules');
    }
};
