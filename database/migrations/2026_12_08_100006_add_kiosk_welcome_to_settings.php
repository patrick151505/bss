<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Settings → Kiosks: the welcome line under "Touch to start" on the kiosk start screen (blank = a standard line). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('eb_settings', 'kiosk_welcome')) {
            Schema::table('eb_settings', function (Blueprint $table) {
                $table->string('kiosk_welcome', 200)->nullable()->after('kiosk_register');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('eb_settings', 'kiosk_welcome')) {
            Schema::table('eb_settings', fn (Blueprint $table) => $table->dropColumn('kiosk_welcome'));
        }
    }
};
