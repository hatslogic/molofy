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
        Schema::create('website_gallery_media', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->string('filename');
            $table->string('caption');
            $table->string('alt');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_wide')->default(false);
            $table->boolean('is_tall')->default(false);
            $table->timestampsTz();

            $table->unique(['path', 'filename']);
            $table->index('sort_order');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE website_gallery_media ADD CONSTRAINT website_gallery_media_sort_order_check CHECK (sort_order >= 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('website_gallery_media');
    }
};
