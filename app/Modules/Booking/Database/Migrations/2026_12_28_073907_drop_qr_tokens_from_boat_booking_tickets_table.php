<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('boat_booking_tickets', function (Blueprint $table): void {
            $table->dropColumn(['qr_token_hash', 'qr_token_encrypted']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('boat_booking_tickets', function (Blueprint $table): void {
            $table->string('qr_token_hash', 64)->nullable()->unique();
            $table->text('qr_token_encrypted')->nullable();
        });
    }
};
