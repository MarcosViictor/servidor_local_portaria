<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_group_links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_id')->unique();
            $table->unsignedBigInteger('vehicle_external_id');
            $table->unsignedBigInteger('group_external_id');
            $table->string('tag_code');
            $table->boolean('active')->default(true);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index('tag_code');
            $table->index('group_external_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_group_links');
    }
};
