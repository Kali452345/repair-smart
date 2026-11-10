<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shop_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->unique()->constrained()->restrictOnDelete();
            $table->string('brand_color', 7)->default('#0F766E');
            $table->string('logo_digest', 64)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->boolean('collection_sms_enabled')->default(true);
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();

            $table->unique(['shop_id', 'id']);
        });

        DB::statement(
            "ALTER TABLE shop_settings ADD CONSTRAINT shop_settings_brand_color_check
             CHECK (brand_color ~ '^#[0-9A-Fa-f]{6}$')",
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shop_settings');
    }
};
