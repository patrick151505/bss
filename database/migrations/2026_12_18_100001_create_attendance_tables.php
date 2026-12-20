<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Attendance monitoring: residents time in and out at the kiosk with their Barangay ID.
 *  • eb_attendances: one attendance (e.g. "Employee Attendance"): who may time in
 *    (tags, flags, age, checked at every scan) and from / until which date.
 *  • eb_attendance_logs: one row per session (Time In → Time Out). Edits keep the
 *    original times; a wrong scan is voided with a reason, never deleted.
 *  • Permissions attendance.view / edit / manage (create attendances) / reports.
 *    Super Admin gets all; Staff view + reports; Viewer view.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        'attendance.view'    => ['Super Admin', 'Staff', 'Viewer'],
        'attendance.edit'    => ['Super Admin'],
        'attendance.manage'  => ['Super Admin'],
        'attendance.reports' => ['Super Admin', 'Staff'],
    ];

    public function up(): void
    {
        if (!Schema::hasTable('eb_attendances')) {
            Schema::create('eb_attendances', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('description', 500)->nullable();
                $table->json('tag_ids')->nullable();             // tags the citizen must have
                $table->string('tag_match', 3)->default('any');  // any | all
                $table->json('flags')->nullable();               // pwd, solo_parent, voter, senior
                $table->unsignedTinyInteger('age_min')->nullable();
                $table->unsignedTinyInteger('age_max')->nullable();
                $table->date('starts_on')->nullable();           // first day people can time in
                $table->date('ends_on')->nullable();             // last day; null = no end date
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('eb_attendance_logs')) {
            Schema::create('eb_attendance_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('attendance_id')->constrained('eb_attendances')->restrictOnDelete();
                $table->unsignedBigInteger('citizen_id')->index();
                $table->dateTime('time_in');
                $table->dateTime('time_out')->nullable();
                $table->string('status', 10)->default('open');   // open | closed | no_out | void
                $table->unsignedInteger('minutes')->default(0);  // worked, counted when closed
                $table->foreignId('in_kiosk_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('out_kiosk_id')->nullable()->constrained('users')->nullOnDelete();
                // Corrections: the first recorded times are kept.
                $table->dateTime('original_time_in')->nullable();
                $table->dateTime('original_time_out')->nullable();
                $table->foreignId('edited_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('edited_at')->nullable();
                $table->string('edit_reason', 500)->nullable();
                $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('voided_at')->nullable();
                $table->string('void_reason', 500)->nullable();
                $table->timestamps();

                $table->index(['citizen_id', 'attendance_id', 'status']);
                $table->index('time_in');
            });
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (self::PERMISSIONS as $name => $roles) {
            $perm = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            Role::whereIn('name', $roles)->get()->each->givePermissionTo($perm);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('eb_attendance_logs');
        Schema::dropIfExists('eb_attendances');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::whereIn('name', array_keys(self::PERMISSIONS))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
