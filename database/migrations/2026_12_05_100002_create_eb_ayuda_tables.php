<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Ayuda (aid distribution).
 *   eb_ayuda             one distribution: what is given, to whom (citizen / family / household) and the rules
 *   eb_ayuda_recipients  the recipient list (a snapshot made from the rules) and who has claimed
 *
 * Permissions: ayuda.view / create / edit / delete, plus ayuda.release (mark claimed on distribution day).
 */
return new class extends Migration {
    const PERMS = ['ayuda.view', 'ayuda.create', 'ayuda.edit', 'ayuda.delete', 'ayuda.release'];
    const ROLES = [
        'Super Admin' => self::PERMS,
        'Staff'       => ['ayuda.view', 'ayuda.create', 'ayuda.edit', 'ayuda.release'],
        'Viewer'      => ['ayuda.view'],
    ];

    public function up(): void
    {
        Schema::create('eb_ayuda', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->date('distribution_date')->nullable();
            $table->decimal('amount', 12, 2)->nullable();          // cash per recipient
            $table->string('goods', 500)->nullable();             // e.g. 5 kg rice, 6 canned goods
            $table->string('unit', 20)->default('citizen');       // citizen | family | household
            $table->string('claim_by', 20)->default('any');       // head | any (family / household only)
            $table->json('rules')->nullable();
            $table->string('status', 20)->default('draft');       // draft | open | closed
            $table->timestamp('list_generated_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('status');
        });

        Schema::create('eb_ayuda_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ayuda_id')->constrained('eb_ayuda')->cascadeOnDelete();
            $table->string('unit_key', 30);                         // c:12 | f:5 | h:3 — one row per unit
            // eb_citizen / eb_family / eb_household ids are signed ints
            $table->integer('citizen_id')->nullable()->index();     // receiver (the citizen, or the head)
            $table->integer('family_id')->nullable()->index();
            $table->integer('household_id')->nullable()->index();
            $table->integer('zone_id')->nullable()->index();        // eb_address id at the time of the list
            $table->string('qualified_by', 500)->nullable();        // why they are on the list
            $table->boolean('added_manually')->default(false);
            $table->timestamp('claimed_at')->nullable();
            $table->integer('claimed_by_citizen_id')->nullable();   // who actually received it
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('remarks', 500)->nullable();
            $table->timestamps();
            $table->unique(['ayuda_id', 'unit_key']);
            $table->index(['ayuda_id', 'claimed_at']);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (self::PERMS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        foreach (self::ROLES as $role => $perms) {
            Role::where('name', $role)->where('guard_name', 'web')->first()?->givePermissionTo($perms);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('eb_ayuda_recipients');
        Schema::dropIfExists('eb_ayuda');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::whereIn('name', self::PERMS)->get()->each->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
