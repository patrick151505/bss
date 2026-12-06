<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Google Fonts links for the ID card designer (one per line). */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('eb_citizen_id_templates', 'font_links')) {
            Schema::table('eb_citizen_id_templates', fn (Blueprint $t) => $t->text('font_links')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('eb_citizen_id_templates', 'font_links')) {
            Schema::table('eb_citizen_id_templates', fn (Blueprint $t) => $t->dropColumn('font_links'));
        }
    }
};
