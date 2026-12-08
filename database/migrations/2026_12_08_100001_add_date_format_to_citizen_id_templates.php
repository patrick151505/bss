<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** How dates print on the Barangay ID: short month (Dec 08, 2026) or whole month (December 08, 2026). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('eb_citizen_id_templates', 'date_format')) {
            Schema::table('eb_citizen_id_templates', function (Blueprint $table) {
                $table->string('date_format', 10)->default('short')->after('font_links');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('eb_citizen_id_templates', 'date_format')) {
            Schema::table('eb_citizen_id_templates', fn (Blueprint $t) => $t->dropColumn('date_format'));
        }
    }
};
