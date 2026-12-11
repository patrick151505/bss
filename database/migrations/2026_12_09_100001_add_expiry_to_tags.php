<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tags that end: a tag can last a set time (e.g. Pregnant: 9 months, Solo Parent ID: 1 year).
 * Each citizen's tag then has its own end date. After that date the tag no longer counts
 * (filters, discounts, ayuda, events), and opening the citizen asks staff to remove or renew it.
 * Existing tags and tagged citizens get no end date, so nothing changes until a tag is set to end.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eb_tags', function (Blueprint $table) {
            if (! Schema::hasColumn('eb_tags', 'expire_value')) {
                $table->unsignedSmallInteger('expire_value')->nullable()->after('description');
            }
            if (! Schema::hasColumn('eb_tags', 'expire_unit')) {
                $table->string('expire_unit', 10)->nullable()->after('expire_value');   // day | week | month | year
            }
        });

        Schema::table('eb_citizen_tag', function (Blueprint $table) {
            if (! Schema::hasColumn('eb_citizen_tag', 'expires_at')) {
                $table->date('expires_at')->nullable()->after('tag_id');
            }
            if (! Schema::hasColumn('eb_citizen_tag', 'created_at')) {
                $table->timestamp('created_at')->nullable()->after('expires_at');
            }
        });
        // New links get the time they were made; links made before this stay empty.
        DB::statement('ALTER TABLE eb_citizen_tag MODIFY created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP');
    }

    public function down(): void
    {
        Schema::table('eb_citizen_tag', function (Blueprint $table) {
            foreach (['created_at', 'expires_at'] as $col) {
                if (Schema::hasColumn('eb_citizen_tag', $col)) $table->dropColumn($col);
            }
        });
        Schema::table('eb_tags', function (Blueprint $table) {
            foreach (['expire_unit', 'expire_value'] as $col) {
                if (Schema::hasColumn('eb_tags', $col)) $table->dropColumn($col);
            }
        });
    }
};
