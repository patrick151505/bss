<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Education Assistance (scholarships / educational assistance for students).
 *   eb_edu_programs                  one assistance program: school year, amount per release, slots, levels
 *   eb_edu_requirements              the program's checklist (Certificate of Enrollment, grades…)
 *   eb_edu_applications              a citizen (student) in a program: school, level, status
 *   eb_edu_application_requirements  which checklist items the student has submitted
 *   eb_edu_releases                  each time assistance was handed to the student
 *
 * Permissions: education.view / create / edit / delete, plus education.approve
 * (approve, waitlist or decline) and education.release (record releases).
 */
return new class extends Migration {
    const PERMS = ['education.view', 'education.create', 'education.edit', 'education.delete', 'education.approve', 'education.release'];
    const ROLES = [
        'Super Admin' => self::PERMS,
        'Staff'       => ['education.view', 'education.create', 'education.edit'],
        'Viewer'      => ['education.view'],
    ];

    public function up(): void
    {
        Schema::create('eb_edu_programs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('school_year', 20)->nullable();           // e.g. 2026-2027
            $table->string('term', 30)->nullable();                  // 1st Semester | 2nd Semester | Summer | Whole year
            $table->decimal('amount', 12, 2)->default(0);            // per release
            $table->unsignedInteger('slots')->nullable();            // null = no limit
            $table->json('levels')->nullable();                      // ['elementary','jhs','shs','college','vocational']
            $table->text('description')->nullable();
            $table->string('status', 20)->default('open');           // open | closed | finished
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('status');
        });

        Schema::create('eb_edu_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('eb_edu_programs')->cascadeOnDelete();
            $table->string('name', 255);
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('eb_edu_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('eb_edu_programs')->cascadeOnDelete();
            // eb_citizen.id is a signed int
            $table->integer('citizen_id')->index();
            $table->string('level', 20);                             // see EduProgram::LEVELS
            $table->string('school_name', 255);
            $table->string('school_address', 255)->nullable();
            $table->string('school_location', 20)->default('province'); // province | manila | other
            $table->string('course', 255)->nullable();               // course / strand
            $table->string('year_level', 50)->nullable();            // Grade 11, 2nd year…
            $table->string('gwa', 20)->nullable();                   // general average
            $table->string('guardian_name', 255)->nullable();
            $table->string('guardian_contact', 50)->nullable();
            $table->text('remarks')->nullable();
            $table->string('status', 20)->default('pending');        // pending | approved | waitlisted | released | rejected | cancelled
            $table->string('status_note', 500)->nullable();          // reason for not approving / cancelling
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['program_id', 'status']);
            $table->index('school_location');
            $table->index('level');
        });

        Schema::create('eb_edu_application_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('eb_edu_applications')->cascadeOnDelete();
            $table->foreignId('requirement_id')->constrained('eb_edu_requirements')->cascadeOnDelete();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['application_id', 'requirement_id'], 'edu_app_req_unique');
        });

        Schema::create('eb_edu_releases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('eb_edu_applications')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('released_on');
            $table->string('received_by', 255)->nullable();          // the student, or the parent/guardian
            $table->string('reference', 100)->nullable();            // voucher / check no.
            $table->string('remarks', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('released_on');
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
        Schema::dropIfExists('eb_edu_releases');
        Schema::dropIfExists('eb_edu_application_requirements');
        Schema::dropIfExists('eb_edu_applications');
        Schema::dropIfExists('eb_edu_requirements');
        Schema::dropIfExists('eb_edu_programs');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::whereIn('name', self::PERMS)->get()->each->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
