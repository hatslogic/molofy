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
        Schema::table('boat_bookings', function (Blueprint $table): void {
            $table->string('payment_status')->default('pending')->after('booking_status');
            $table->index('payment_status');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE boat_bookings ADD CONSTRAINT boat_bookings_payment_status_check CHECK (payment_status IN ('paid', 'pending', 'failed', 'refunded', 'partially_refunded', 'refund_pending', 'examination_required'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE boat_bookings DROP CONSTRAINT IF EXISTS boat_bookings_payment_status_check');
        }

        Schema::table('boat_bookings', function (Blueprint $table): void {
            $table->dropIndex(['payment_status']);
            $table->dropColumn('payment_status');
        });
    }
};
