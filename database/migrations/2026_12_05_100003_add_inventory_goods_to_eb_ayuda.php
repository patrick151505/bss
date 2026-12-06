<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ayuda: cash, goods or both. Goods are Inventory items with a quantity per
 * recipient; stock is deducted each time a recipient claims.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('eb_ayuda', function (Blueprint $table) {
            $table->string('aid_type', 10)->default('cash')->after('distribution_date');   // cash | goods | both
        });

        // Existing records: work out the type from what was filled in.
        DB::table('eb_ayuda')->update(['aid_type' => DB::raw("CASE
            WHEN amount > 0 AND goods IS NOT NULL AND goods <> '' THEN 'both'
            WHEN goods IS NOT NULL AND goods <> '' THEN 'goods'
            ELSE 'cash' END")]);

        Schema::create('eb_ayuda_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ayuda_id')->constrained('eb_ayuda')->cascadeOnDelete();
            $table->unsignedBigInteger('item_id')->index();           // eb_inventory_items
            $table->unsignedInteger('quantity');                      // per recipient
            $table->string('name', 255);                              // item name when added
            $table->string('unit', 50)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['ayuda_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eb_ayuda_items');
        Schema::table('eb_ayuda', fn (Blueprint $table) => $table->dropColumn('aid_type'));
    }
};
