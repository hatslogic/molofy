<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('boat_provider_scan_access', function (Blueprint $table) {
            $table->dropUnique(['scan_token_hash']);
            $table->dropColumn(['scan_token_hash', 'scan_token_encrypted', 'pin_hash']);

            $table->string('scan_link', 500)->nullable()->unique()->after('provider_id');
            $table->text('pin_encrypted')->nullable()->after('scan_link');
        });
    }

    public function down(): void
    {
        Schema::table('boat_provider_scan_access', function (Blueprint $table) {
            $table->dropUnique(['scan_link']);
            $table->dropColumn(['scan_link', 'pin_encrypted']);
            $table->string('scan_token_hash', 64)->unique()->after('provider_id');
            $table->text('scan_token_encrypted')->after('scan_token_hash');
            $table->string('pin_hash')->default('')->after('scan_token_encrypted');
        });
    }
};
