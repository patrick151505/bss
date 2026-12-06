<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Since birth" for Month / Year of Stay: the stay follows the birthday.
 * Citizens whose stay is already their birth month are marked, so they follow it too.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('eb_citizen', 'stay_since_birth')) {
            Schema::table('eb_citizen', function (Blueprint $table) {
                $table->boolean('stay_since_birth')->default(false)->after('year_stay');
            });
        }

        DB::table('eb_citizen')->whereNotNull('bday')->whereNotNull('year_stay')
            ->whereRaw("DATE_FORMAT(year_stay, '%Y-%m') = DATE_FORMAT(bday, '%Y-%m')")
            ->update(['stay_since_birth' => 1]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('eb_citizen', 'stay_since_birth')) {
            Schema::table('eb_citizen', fn (Blueprint $table) => $table->dropColumn('stay_since_birth'));
        }
    }
};
