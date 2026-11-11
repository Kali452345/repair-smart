<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Store the original and generated derivative locations alongside the
     * primary image row so takedown can remove every stored file.
     */
    public function up(): void
    {
        Schema::table('catalog_images', function (Blueprint $table) {
            $table->jsonb('derivatives')->nullable()->after('path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('catalog_images', function (Blueprint $table) {
            $table->dropColumn('derivatives');
        });
    }
};
