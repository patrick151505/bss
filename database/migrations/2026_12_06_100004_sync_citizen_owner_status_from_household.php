<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A citizen's Owner Status follows their household: copy each household's ownership
 * (where it is set) to everyone in its families. Households without it are left alone.
 */
return new class extends Migration {
    public function up(): void
    {
        $join = fn () => DB::table('eb_citizen as c')
            ->join('eb_family as f', 'f.id', '=', 'c.familyId')
            ->join('eb_household as h', 'h.id', '=', 'f.householdId');

        $join()->where('h.ownership', 'owned')->update(['c.owner_status' => 1, 'c.house_owner_name' => null]);
        $join()->where('h.ownership', 'rented')->update(['c.owner_status' => 0, 'c.house_owner_name' => DB::raw('h.owner_name')]);
    }

    public function down(): void
    {
        // Data copy only; nothing to undo.
    }
};
