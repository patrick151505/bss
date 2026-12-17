<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PIN login on a trusted device + auto-lock when idle.
 *  • eb_trusted_devices: one row per remembered browser. Only hashes are stored:
 *    the device token as SHA-256, the PIN like a password (bcrypt).
 *  • eb_settings.auto_lock_minutes: idle minutes before the screen locks (0 = off).
 *  • The old "Remember me" cookie (signs in for years with no password) is retired:
 *    clearing every remember_token makes the cookies already out there stop working.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('eb_trusted_devices')) {
            Schema::create('eb_trusted_devices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->char('token_hash', 64)->unique();
                $table->string('pin_hash');
                $table->string('label', 150)->nullable();
                $table->string('ip', 45)->nullable();
                $table->unsignedTinyInteger('failed_attempts')->default(0);
                $table->timestamp('last_used_at')->nullable();
                $table->dateTime('expires_at')->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasColumn('eb_settings', 'auto_lock_minutes')) {
            Schema::table('eb_settings', function (Blueprint $table) {
                $table->unsignedSmallInteger('auto_lock_minutes')->default(5);
            });
        }

        DB::table('users')->update(['remember_token' => null]);
    }

    public function down(): void
    {
        Schema::dropIfExists('eb_trusted_devices');

        if (Schema::hasColumn('eb_settings', 'auto_lock_minutes')) {
            Schema::table('eb_settings', function (Blueprint $table) {
                $table->dropColumn('auto_lock_minutes');
            });
        }
    }
};
