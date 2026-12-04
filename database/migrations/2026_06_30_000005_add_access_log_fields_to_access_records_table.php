<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('access_records', function (Blueprint $table) {
            $table->unsignedBigInteger('vehicle_group_link_external_id')->nullable()->after('tag_binding_external_id');
            $table->string('deny_reason')->nullable()->after('decision');
        });
    }

    public function down(): void
    {
        Schema::table('access_records', function (Blueprint $table) {
            $table->dropColumn(['vehicle_group_link_external_id', 'deny_reason']);
        });
    }
};
