<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('boat_booking_holds', function (Blueprint $table) {
            $table->string('ip_hash', 64)->nullable()->index();
            $table->string('session_hash', 64)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('boat_booking_holds', function (Blueprint $table) {
            $table->dropColumn(['ip_hash', 'session_hash']);
        });
    }
};
