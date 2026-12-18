<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add denormalized provider / boat / experience references on bookings.
     */
    public function up(): void
    {
        Schema::table('boat_bookings', function (Blueprint $table) {
            $table->foreignId('provider_id')
                ->nullable()
                ->after('departure_id')
                ->constrained('providers')
                ->restrictOnDelete();
            $table->foreignId('boat_id')
                ->nullable()
                ->after('provider_id')
                ->constrained('boats')
                ->restrictOnDelete();
            $table->foreignId('experience_id')
                ->nullable()
                ->after('boat_id')
                ->constrained('boat_experiences')
                ->restrictOnDelete();
            $table->string('provider_name')->nullable()->after('experience_id');
            $table->string('boat_name')->nullable()->after('provider_name');
            $table->string('experience_name')->nullable()->after('boat_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('boat_bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('provider_id');
            $table->dropConstrainedForeignId('boat_id');
            $table->dropConstrainedForeignId('experience_id');
            $table->dropColumn(['provider_name', 'boat_name', 'experience_name']);
        });
    }
};
