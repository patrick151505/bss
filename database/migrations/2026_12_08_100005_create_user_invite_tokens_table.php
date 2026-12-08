<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Invite links for new user accounts (Users → Add User → Send an invite link): the new user
 * opens the link and sets their own password. Kept apart from password reset tokens so an
 * invite can last 7 days while a reset link still lasts 60 minutes. A row is removed once
 * the password is set.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_invite_tokens')) {
            Schema::create('user_invite_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_invite_tokens');
    }
};
