<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tag_bindings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_id')->unique();
            $table->unsignedBigInteger('tag_external_id');
            $table->string('binding_type');
            $table->unsignedBigInteger('staff_external_id')->nullable();
            $table->unsignedBigInteger('vehicle_external_id')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index('tag_external_id');
            $table->index(['tag_external_id', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tag_bindings');
    }
};
