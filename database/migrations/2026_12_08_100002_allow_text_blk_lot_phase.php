<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Blk / Lot / Phase can hold letters in some subdivisions (Blk 4A, Lot 12-B, Phase 2B).
 * Each zone says per field whether it takes numbers only (the default) or letters too:
 * eb_address.field_types = {"blk":"number|text","lot":...,"phase":...}.
 * The columns become text up to 100 (a part may be a street or building name); existing numbers stay as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('eb_address', 'field_types')) {
            Schema::table('eb_address', fn ($t) => $t->json('field_types')->nullable()->after('rules_required'));
        }

        DB::statement('ALTER TABLE eb_citizen MODIFY blk VARCHAR(100) NULL, MODIFY lot VARCHAR(100) NULL, MODIFY phase VARCHAR(100) NULL');
        DB::statement('ALTER TABLE eb_household MODIFY blk VARCHAR(100) NULL, MODIFY lot VARCHAR(100) NULL');
    }

    public function down(): void
    {
        // Letters cannot go back into a number column: clear them first.
        foreach (['blk', 'lot', 'phase'] as $c) {
            DB::table('eb_citizen')->whereNotNull($c)->where($c, 'not regexp', '^[0-9]+$')->update([$c => null]);
        }
        foreach (['blk', 'lot'] as $c) {
            DB::table('eb_household')->whereNotNull($c)->where($c, 'not regexp', '^[0-9]+$')->update([$c => null]);
        }
        DB::statement('ALTER TABLE eb_citizen MODIFY blk INT NULL, MODIFY lot INT NULL, MODIFY phase INT NULL');
        DB::statement('ALTER TABLE eb_household MODIFY blk INT NULL, MODIFY lot INT NULL');

        if (Schema::hasColumn('eb_address', 'field_types')) {
            Schema::table('eb_address', fn ($t) => $t->dropColumn('field_types'));
        }
    }
};
