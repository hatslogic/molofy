<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boat_booking_check_in_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('check_in_id')->constrained('boat_booking_check_ins')->cascadeOnDelete();
            $table->foreignId('booking_item_id')->constrained('boat_booking_items')->cascadeOnDelete();
            $table->integer('quantity');
            $table->timestampsTz();
            $table->unique(['check_in_id', 'booking_item_id'], 'boat_booking_check_in_items_unique');
            $table->index('booking_item_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE boat_booking_check_in_items ADD CONSTRAINT boat_booking_check_in_items_quantity_check CHECK (quantity >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('boat_booking_check_in_items');
    }
};
