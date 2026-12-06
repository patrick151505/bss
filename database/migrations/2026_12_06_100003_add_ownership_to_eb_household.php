<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * House ownership per household: owned or rented, and who owns it when rented.
 * Filled from the household head's "Owner / Renter" answer where it is clear:
 * Owner → owned; Renter with an owner name → rented. Others stay empty ("Not set").
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('eb_household', function (Blueprint $t) {
            if (! Schema::hasColumn('eb_household', 'ownership'))     $t->string('ownership', 10)->nullable();   // owned | rented
            if (! Schema::hasColumn('eb_household', 'owner_name'))    $t->string('owner_name', 150)->nullable();
            if (! Schema::hasColumn('eb_household', 'owner_contact')) $t->string('owner_contact', 30)->nullable();
        });

        DB::table('eb_household as h')->join('eb_citizen as c', 'c.id', '=', 'h.citizenHeadId')
            ->whereNull('h.ownership')->where('c.owner_status', 1)
            ->update(['h.ownership' => 'owned']);
        DB::table('eb_household as h')->join('eb_citizen as c', 'c.id', '=', 'h.citizenHeadId')
            ->whereNull('h.ownership')->where('c.owner_status', 0)
            ->whereNotNull('c.house_owner_name')->where('c.house_owner_name', '!=', '')
            ->update(['h.ownership' => 'rented', 'h.owner_name' => DB::raw('c.house_owner_name')]);
    }

    public function down(): void
    {
        Schema::table('eb_household', function (Blueprint $t) {
            $t->dropColumn(array_values(array_filter(['ownership', 'owner_name', 'owner_contact'], fn ($c) => Schema::hasColumn('eb_household', $c))));
        });
    }
};
