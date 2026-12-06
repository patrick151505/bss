<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Zones can be put in any order (Settings → Zones, drag and drop). Existing zones start in
 * natural A–Z order, so "PUROK 2" comes before "PUROK 10".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('eb_address', 'sort_order')) {
            Schema::table('eb_address', function (Blueprint $table) {
                $table->unsignedInteger('sort_order')->default(0)->after('description');
            });
        }

        $zones = DB::table('eb_address')->get(['id', 'description'])
            ->sort(fn ($a, $b) => strnatcasecmp($a->description, $b->description))->values();
        foreach ($zones as $i => $z) {
            DB::table('eb_address')->where('id', $z->id)->update(['sort_order' => $i + 1]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('eb_address', 'sort_order')) {
            Schema::table('eb_address', fn (Blueprint $table) => $table->dropColumn('sort_order'));
        }
    }
};
