<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_runs', function (Blueprint $table) {
            $table->id();
            $table->string('status');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('updated_since')->nullable();
            $table->timestamp('synced_through')->nullable();
            $table->json('counts')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['status', 'synced_through']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_runs');
    }
};
