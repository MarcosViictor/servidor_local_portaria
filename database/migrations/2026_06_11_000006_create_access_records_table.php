<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_records', function (Blueprint $table) {
            $table->id();
            $table->string('tag_code')->nullable();
            $table->unsignedBigInteger('portaria_external_id')->nullable();
            $table->unsignedBigInteger('tag_binding_external_id')->nullable();
            $table->string('decision');
            $table->string('type');
            $table->string('operator')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_records');
    }
};
