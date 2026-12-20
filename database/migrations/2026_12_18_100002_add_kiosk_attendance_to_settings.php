<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Settings → Kiosks → "Show Time In / Time Out" on the kiosk menu. Off until turned on. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('eb_settings', 'kiosk_attendance')) {
            Schema::table('eb_settings', function (Blueprint $table) {
                $table->boolean('kiosk_attendance')->default(false)->after('kiosk_register');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('eb_settings', 'kiosk_attendance')) {
            Schema::table('eb_settings', fn (Blueprint $table) => $table->dropColumn('kiosk_attendance'));
        }
    }
};
