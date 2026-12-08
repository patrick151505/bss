<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Settings → Kiosks: show or hide "Register as a resident" on the kiosk menu (on by default). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('eb_settings', 'kiosk_register')) {
            Schema::table('eb_settings', function (Blueprint $table) {
                $table->boolean('kiosk_register')->default(true)->after('purpose_sort');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('eb_settings', 'kiosk_register')) {
            Schema::table('eb_settings', fn (Blueprint $table) => $table->dropColumn('kiosk_register'));
        }
    }
};
