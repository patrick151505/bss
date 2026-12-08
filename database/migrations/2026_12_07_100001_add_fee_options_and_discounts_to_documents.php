<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Document fees that vary per request, and discounts (PWD, senior, solo parent, tags) per document type.
 * A request keeps the fee before discount and the discount it got.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eb_document_types', function (Blueprint $table) {
            if (! Schema::hasColumn('eb_document_types', 'fee_variable')) {
                $table->boolean('fee_variable')->default(false)->after('fee');   // staff enter the amount on each request
            }
            if (! Schema::hasColumn('eb_document_types', 'discounts')) {
                $table->json('discounts')->nullable()->after('fee_variable');    // [{who: pwd|senior|solo_parent|tag:ID, percent}]
            }
        });

        Schema::table('eb_document_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('eb_document_requests', 'base_fee')) {
                $table->decimal('base_fee', 10, 2)->nullable()->after('fee');    // fee before discount
            }
            if (! Schema::hasColumn('eb_document_requests', 'discount_percent')) {
                $table->unsignedTinyInteger('discount_percent')->nullable()->after('base_fee');
            }
            if (! Schema::hasColumn('eb_document_requests', 'discount_label')) {
                $table->string('discount_label', 150)->nullable()->after('discount_percent');
            }
        });
    }

    public function down(): void
    {
        Schema::table('eb_document_requests', fn (Blueprint $t) => $t->dropColumn(['base_fee', 'discount_percent', 'discount_label']));
        Schema::table('eb_document_types', fn (Blueprint $t) => $t->dropColumn(['fee_variable', 'discounts']));
    }
};
