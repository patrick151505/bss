<?php

use App\Models\AyudaRecipient;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ayuda claim stubs: every recipient gets a unique code printed as a QR on a
 * stub. Scanning the stub on the release screen releases that recipient's ayuda.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('eb_ayuda_recipients', function (Blueprint $table) {
            $table->string('stub_code', 20)->nullable()->unique()->after('unit_key');
            $table->boolean('claimed_with_stub')->default(false)->after('claimed_by_citizen_id');
        });

        // Codes for the lists made before stubs existed.
        DB::table('eb_ayuda_recipients')->whereNull('stub_code')->orderBy('id')->select('id')
            ->chunkById(500, function ($rows) {
                foreach ($rows as $r) {
                    DB::table('eb_ayuda_recipients')->where('id', $r->id)->update(['stub_code' => AyudaRecipient::newStubCode()]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('eb_ayuda_recipients', function (Blueprint $table) {
            $table->dropUnique(['stub_code']);
            $table->dropColumn(['stub_code', 'claimed_with_stub']);
        });
    }
};
