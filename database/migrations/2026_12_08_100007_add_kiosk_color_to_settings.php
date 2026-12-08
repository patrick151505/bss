<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Settings → Kiosks: colour of the start screen top bar and welcome panel (#rrggbb; empty = white). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('eb_settings', 'kiosk_color')) {
            Schema::table('eb_settings', function (Blueprint $table) {
                $table->string('kiosk_color', 7)->nullable()->after('kiosk_welcome');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('eb_settings', 'kiosk_color')) {
            Schema::table('eb_settings', fn (Blueprint $table) => $table->dropColumn('kiosk_color'));
        }
    }
};
