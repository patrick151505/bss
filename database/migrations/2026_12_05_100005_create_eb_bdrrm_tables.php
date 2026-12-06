<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * BDRRM (disaster response): evacuation centers, incidents and evacuees.
 *   eb_bdrrm_centers           evacuation centers (set up once, reused per incident)
 *   eb_bdrrm_incidents         one disaster (typhoon, flood, fire …) and the zones it affects
 *   eb_bdrrm_incident_centers  which centers are open for an incident
 *   eb_bdrrm_evacuees          one row per person per incident: where they are now
 *
 * Permissions: bdrrm.view, bdrrm.checkin (check in / out at a center), bdrrm.manage
 * (incidents, centers, close an incident).
 */
return new class extends Migration {
    const PERMS = ['bdrrm.view', 'bdrrm.checkin', 'bdrrm.manage'];
    const ROLES = [
        'Super Admin' => self::PERMS,
        'Staff'       => ['bdrrm.view', 'bdrrm.checkin'],
        'Viewer'      => ['bdrrm.view'],
    ];

    public function up(): void
    {
        Schema::create('eb_bdrrm_centers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->integer('zone_id')->nullable()->index();          // eb_address id
            $table->string('address', 255)->nullable();
            $table->unsignedInteger('capacity')->nullable();          // persons
            $table->string('contact_person', 150)->nullable();
            $table->string('contact_number', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('eb_bdrrm_incidents', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('type', 30)->default('typhoon');
            $table->string('alert_level', 100)->nullable();           // e.g. Signal No. 3, Red rainfall warning
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->json('zones')->nullable();                        // affected zones (empty = all)
            $table->text('description')->nullable();
            $table->string('status', 20)->default('active');          // active | closed
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('status');
        });

        Schema::create('eb_bdrrm_incident_centers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('eb_bdrrm_incidents')->cascadeOnDelete();
            $table->foreignId('center_id')->constrained('eb_bdrrm_centers')->cascadeOnDelete();
            $table->unique(['incident_id', 'center_id']);
        });

        Schema::create('eb_bdrrm_evacuees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('eb_bdrrm_incidents')->cascadeOnDelete();
            // Residents point to eb_citizen (signed ints); non-residents have a name instead.
            $table->integer('citizen_id')->nullable();
            $table->integer('family_id')->nullable()->index();
            $table->integer('household_id')->nullable()->index();
            $table->integer('zone_id')->nullable()->index();
            $table->string('name', 150)->nullable();                  // non-residents
            $table->unsignedTinyInteger('age')->nullable();           // non-residents
            $table->unsignedTinyInteger('sex')->nullable();           // non-residents: 1 male, 2 female
            $table->string('origin', 255)->nullable();                // non-residents: where they came from
            $table->string('family_label', 150)->nullable();          // non-residents: who they came with
            $table->foreignId('center_id')->nullable()->constrained('eb_bdrrm_centers')->nullOnDelete();
            $table->string('status', 20)->default('inside');          // see BdrrmEvacuee::STATUSES
            $table->dateTime('checked_in_at')->nullable();            // first time inside a center
            $table->dateTime('checked_out_at')->nullable();
            $table->boolean('is_pregnant')->default(false);
            $table->boolean('is_lactating')->default(false);
            $table->string('remarks', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['incident_id', 'citizen_id']);
            $table->index(['incident_id', 'status']);
            $table->index(['incident_id', 'center_id']);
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
        Schema::dropIfExists('eb_bdrrm_evacuees');
        Schema::dropIfExists('eb_bdrrm_incident_centers');
        Schema::dropIfExists('eb_bdrrm_incidents');
        Schema::dropIfExists('eb_bdrrm_centers');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::whereIn('name', self::PERMS)->get()->each->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
