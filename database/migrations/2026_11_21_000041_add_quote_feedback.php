<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_quotes', function (Blueprint $table): void {
            $table->string('response_note', 300)->nullable();
            $table->index(['shop_id', 'decided_at']);
        });
    }

    public function down(): void
    {
        Schema::table('repair_quotes', function (Blueprint $table): void {
            $table->dropIndex(['shop_id', 'decided_at']);
            $table->dropColumn('response_note');
        });
    }
};
