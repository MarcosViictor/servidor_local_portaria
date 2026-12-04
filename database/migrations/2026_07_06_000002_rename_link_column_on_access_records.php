<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('access_records', function (Blueprint $table) {
            $table->unsignedBigInteger('tag_group_link_external_id')->nullable()->after('tag_binding_external_id');
        });
        DB::statement('UPDATE access_records SET tag_group_link_external_id = vehicle_group_link_external_id');
        Schema::table('access_records', function (Blueprint $table) {
            $table->dropColumn('vehicle_group_link_external_id');
        });
    }

    public function down(): void
    {
        Schema::table('access_records', function (Blueprint $table) {
            $table->unsignedBigInteger('vehicle_group_link_external_id')->nullable()->after('tag_binding_external_id');
        });
        DB::statement('UPDATE access_records SET vehicle_group_link_external_id = tag_group_link_external_id');
        Schema::table('access_records', function (Blueprint $table) {
            $table->dropColumn('tag_group_link_external_id');
        });
    }
};
