<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Documents → Purposes: how the Purpose list is ordered.
 * 'az' = alphabetical (default), 'manual' = the order set by drag and drop.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('eb_settings', 'purpose_sort')) {
            Schema::table('eb_settings', function (Blueprint $table) {
                $table->string('purpose_sort', 10)->default('az');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('eb_settings', 'purpose_sort')) {
            Schema::table('eb_settings', function (Blueprint $table) {
                $table->dropColumn('purpose_sort');
            });
        }
    }
};
