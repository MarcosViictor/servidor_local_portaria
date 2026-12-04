<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tag_group_links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_id')->unique();
            $table->string('binding_type')->default('vehicle');
            $table->unsignedBigInteger('vehicle_external_id')->nullable();
            $table->unsignedBigInteger('staff_external_id')->nullable();
            $table->unsignedBigInteger('group_external_id');
            $table->string('tag_code');
            $table->boolean('active')->default(true);
            $table->boolean('removed')->default(false);
            $table->string('license_plate')->nullable();
            $table->string('model')->nullable();
            $table->string('brand')->nullable();
            $table->string('color')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index('tag_code');
            $table->index('group_external_id');
            $table->index('staff_external_id');
        });

        // Preserva os vínculos de veículo existentes, marcando-os como binding_type='vehicle'.
        DB::table('tag_group_links')->insertUsing(
            ['external_id', 'binding_type', 'vehicle_external_id', 'group_external_id', 'tag_code', 'active', 'removed', 'synced_at', 'created_at', 'updated_at'],
            DB::table('vehicle_group_links')->selectRaw(
                "external_id, 'vehicle' as binding_type, vehicle_external_id, group_external_id, tag_code, active, removed, synced_at, created_at, updated_at"
            )
        );

        Schema::dropIfExists('vehicle_group_links');
    }

    public function down(): void
    {
        Schema::create('vehicle_group_links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_id')->unique();
            $table->unsignedBigInteger('vehicle_external_id');
            $table->unsignedBigInteger('group_external_id');
            $table->string('tag_code');
            $table->boolean('active')->default(true);
            $table->boolean('removed')->default(false);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index('tag_code');
            $table->index('group_external_id');
        });

        DB::table('vehicle_group_links')->insertUsing(
            ['external_id', 'vehicle_external_id', 'group_external_id', 'tag_code', 'active', 'removed', 'synced_at', 'created_at', 'updated_at'],
            DB::table('tag_group_links')->where('binding_type', 'vehicle')->selectRaw(
                'external_id, vehicle_external_id, group_external_id, tag_code, active, removed, synced_at, created_at, updated_at'
            )
        );

        Schema::dropIfExists('tag_group_links');
    }
};
