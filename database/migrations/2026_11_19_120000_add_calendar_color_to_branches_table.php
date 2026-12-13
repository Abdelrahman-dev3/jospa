<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One calendar color per branch. When set, every booking of the branch uses it
     * on the dashboard calendar (home bookings and check-in keep their own colors).
     */
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            if (! Schema::hasColumn('branches', 'calendar_color')) {
                $table->string('calendar_color', 7)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            if (Schema::hasColumn('branches', 'calendar_color')) {
                $table->dropColumn('calendar_color');
            }
        });
    }
};
