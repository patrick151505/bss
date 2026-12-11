<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * eb_tags.expire_date — a tag can end on a set date for everyone who has it
 * (e.g. "4Ps 2026 batch" ends Dec 31, 2026), besides "after a set time".
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('eb_tags', function (Blueprint $table) {
            $table->date('expire_date')->nullable()->after('expire_unit');
        });
    }

    public function down(): void
    {
        Schema::table('eb_tags', function (Blueprint $table) {
            $table->dropColumn('expire_date');
        });
    }
};
