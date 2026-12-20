<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Duty hours for an attendance: start and end time, grace minutes and duty days.
 * Late, undertime and absent are worked out from the time logs, so nothing else
 * is stored and fixes to a time log are always reflected.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eb_attendances', function (Blueprint $t) {
            $t->time('duty_start')->nullable()->after('ends_on');
            $t->time('duty_end')->nullable()->after('duty_start');
            $t->unsignedSmallInteger('grace_minutes')->default(0)->after('duty_end');
            $t->json('duty_days')->nullable()->after('grace_minutes'); // ISO weekdays, 1 = Monday … 7 = Sunday
        });
    }

    public function down(): void
    {
        Schema::table('eb_attendances', function (Blueprint $t) {
            $t->dropColumn(['duty_start', 'duty_end', 'grace_minutes', 'duty_days']);
        });
    }
};
