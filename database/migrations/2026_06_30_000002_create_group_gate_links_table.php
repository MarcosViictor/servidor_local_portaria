<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_gate_links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_id')->unique();
            $table->unsignedBigInteger('group_external_id');
            $table->unsignedBigInteger('gate_external_id');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index('group_external_id');
            $table->index('gate_external_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_gate_links');
    }
};
