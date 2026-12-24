<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Share seasons across experiences.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE boat_experience_seasons DROP CONSTRAINT IF EXISTS boat_experience_seasons_no_overlap');
        }

        Schema::table('boat_experience_seasons', function (Blueprint $table): void {
            $table->dropIndex(['experience_id']);
            $table->dropConstrainedForeignId('experience_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE boat_experience_seasons ADD CONSTRAINT boat_experience_seasons_no_overlap EXCLUDE USING gist (daterange(start_date, end_date, '[]') WITH &&) WHERE (is_active)");
        }
    }

    /**
     * Restore experience ownership on seasons.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE boat_experience_seasons DROP CONSTRAINT IF EXISTS boat_experience_seasons_no_overlap');
        }

        Schema::table('boat_experience_seasons', function (Blueprint $table): void {
            $table->foreignId('experience_id')->nullable()->constrained('boat_experiences')->restrictOnDelete();
            $table->index('experience_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE boat_experience_seasons ADD CONSTRAINT boat_experience_seasons_no_overlap EXCLUDE USING gist (experience_id WITH =, daterange(start_date, end_date, '[]') WITH &&) WHERE (is_active)");
        }
    }
};
