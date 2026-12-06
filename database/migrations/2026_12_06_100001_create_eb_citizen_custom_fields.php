<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Custom citizen fields (Settings → Citizen Fields → Additional fields).
 *   eb_citizen_custom_fields  the field definitions (label, placeholder key, type, required …)
 *   eb_citizen.custom_fields  each citizen's answers, as JSON {key: value}
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('eb_citizen_custom_fields', function (Blueprint $table) {
            $table->id();
            $table->string('label', 120);
            $table->string('key', 60)->unique();      // placeholder tag, fixed once created
            $table->string('type', 20)->default('text');
            $table->json('options')->nullable();      // choices for "select"
            $table->string('help', 255)->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('on_minor')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        if (! Schema::hasColumn('eb_citizen', 'custom_fields')) {
            Schema::table('eb_citizen', function (Blueprint $table) {
                $table->json('custom_fields')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('eb_citizen', 'custom_fields')) {
            Schema::table('eb_citizen', fn (Blueprint $table) => $table->dropColumn('custom_fields'));
        }
        Schema::dropIfExists('eb_citizen_custom_fields');
    }
};
