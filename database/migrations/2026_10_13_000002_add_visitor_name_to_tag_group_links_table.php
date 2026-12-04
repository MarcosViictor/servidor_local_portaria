<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tag_group_links', function (Blueprint $table) {
            // Nome digitado do visitante (binding_type = 'visitor'), que não tem cadastro no servidor central.
            $table->string('visitor_name')->nullable()->after('staff_external_id');
        });
    }

    public function down(): void
    {
        Schema::table('tag_group_links', function (Blueprint $table) {
            $table->dropColumn('visitor_name');
        });
    }
};
