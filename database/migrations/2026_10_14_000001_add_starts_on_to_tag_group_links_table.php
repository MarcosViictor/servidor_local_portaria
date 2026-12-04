<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tag_group_links', function (Blueprint $table) {
            // Primeiro dia em que a tag vale (desde a meia-noite, horário local). null = sem início marcado.
            $table->date('starts_on')->nullable()->after('active');
        });
    }

    public function down(): void
    {
        Schema::table('tag_group_links', function (Blueprint $table) {
            $table->dropColumn('starts_on');
        });
    }
};
