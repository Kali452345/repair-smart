<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the global device catalog foundation. Entries are curated reference
     * data; existing device text snapshots remain authoritative and are never
     * rewritten or backfilled from the catalog.
     */
    public function up(): void
    {
        Schema::create('device_catalog_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug', 120)->unique();
            $table->string('device_type', 40);
            $table->string('make', 40);
            $table->string('model', 80);
            $table->string('variant', 80)->nullable();
            $table->jsonb('aliases')->nullable();
            $table->jsonb('key_specs')->nullable();
            $table->string('status', 16)->default('draft');
            $table->string('source', 500)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['device_type', 'make', 'status']);
            $table->index(['status', 'make', 'model']);
        });

        DB::statement(
            "ALTER TABLE device_catalog_entries ADD CONSTRAINT device_catalog_entries_status_check
             CHECK (status IN ('draft', 'published', 'retired'))",
        );

        Schema::create('catalog_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('catalog_entry_id')
                ->constrained('device_catalog_entries')
                ->cascadeOnDelete();
            $table->string('kind', 20)->default('product');
            $table->string('disk', 20)->default('public');
            $table->string('path', 500);
            $table->string('mime_type', 80);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedBigInteger('bytes');
            $table->string('sha256', 64);
            $table->string('alt_text', 200);
            $table->string('attribution', 300)->nullable();
            $table->string('license', 80)->nullable();
            $table->string('source_url', 500)->nullable();
            $table->timestamp('taken_down_at')->nullable();
            $table->timestamps();

            $table->unique(['catalog_entry_id', 'sha256']);
            $table->index(['catalog_entry_id', 'kind']);
        });

        DB::statement(
            "ALTER TABLE catalog_images ADD CONSTRAINT catalog_images_kind_check
             CHECK (kind IN ('product', 'board', 'other'))",
        );

        DB::statement(
            "ALTER TABLE catalog_images ADD CONSTRAINT catalog_images_disk_check
             CHECK (disk IN ('public', 'local'))",
        );

        Schema::table('devices', function (Blueprint $table) {
            // Optional reference only. The copied type/make/model remain the
            // historical snapshot if the catalog entry is retired or edited.
            $table->uuid('catalog_device_id')->nullable()->after('customer_id');
            $table->foreign('catalog_device_id')
                ->references('id')
                ->on('device_catalog_entries')
                ->nullOnDelete();
            $table->index('catalog_device_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropForeign(['catalog_device_id']);
            $table->dropIndex(['catalog_device_id']);
            $table->dropColumn('catalog_device_id');
        });

        Schema::dropIfExists('catalog_images');
        Schema::dropIfExists('device_catalog_entries');
    }
};
