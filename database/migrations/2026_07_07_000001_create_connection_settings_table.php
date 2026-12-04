<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('connection_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('portaria_external_id')->unique();
            $table->string('raspberry_host')->nullable();
            $table->string('central_base_url')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('connection_settings');
    }
};
