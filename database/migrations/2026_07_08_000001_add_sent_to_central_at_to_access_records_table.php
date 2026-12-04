<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('access_records', function (Blueprint $table) {
            // null = pendente. É o cursor do outbox (whereNull). Indexado para
            // manter a varredura de pendentes eficiente conforme a tabela cresce.
            $table->timestamp('sent_to_central_at')->nullable()->index()->after('decided_at');
        });
    }

    public function down(): void
    {
        Schema::table('access_records', function (Blueprint $table) {
            $table->dropColumn('sent_to_central_at');
        });
    }
};
