<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A citizen (student) in an Education Assistance program: their school, level,
 * the checklist items they have submitted, status and the releases they got.
 */
class EduApplication extends Model
{
    use SoftDeletes;

    protected $table = 'eb_edu_applications';

    protected $fillable = [
        'program_id', 'citizen_id', 'level', 'school_name', 'school_address', 'school_location',
        'course', 'year_level', 'gwa', 'guardian_name', 'guardian_contact', 'remarks',
        'status', 'status_note', 'decided_by', 'decided_at', 'created_by', 'updated_by',
    ];

    protected $casts = ['decided_at' => 'datetime'];

    /** status => [label, tone]; tone = dot-pill color. */
    const STATUSES = [
        'pending'    => ['For review',   'yellow'],
        'approved'   => ['Approved',     'blue'],
        'waitlisted' => ['Waitlisted',   'orange'],
        'released'   => ['Released',     'green'],
        'rejected'   => ['Not approved', 'red'],
        'cancelled'  => ['Cancelled',    'gray'],
    ];

    /** Statuses that count as a beneficiary (not declined or cancelled). */
    const ACTIVE_STATUSES = ['pending', 'approved', 'waitlisted', 'released'];

    const LOCATIONS = ['province', 'manila', 'other'];

    /** Where the school is: "Within Batangas" / "Metro Manila" / "Other area". */
    public static function locationLabels(): array
    {
        $province = trim((string) Setting::instance()->province);
        return [
            'province' => $province !== '' ? "Within {$province}" : 'Within the province',
            'manila'   => 'Metro Manila',
            'other'    => 'Other area',
        ];
    }

    /** Tailwind classes for each status tone: [pill, dot]. */
    const TONES = [
        'yellow' => ['bg-yellow-100 text-yellow-800', 'bg-yellow-400'],
        'blue'   => ['bg-primary/25 text-sky-800',    'bg-primary'],
        'orange' => ['bg-orange-100 text-orange-800', 'bg-orange-400'],
        'green'  => ['bg-green-100 text-green-800',   'bg-green-400'],
        'red'    => ['bg-red-100 text-red-800',       'bg-red-400'],
        'gray'   => ['bg-gray-100 text-gray-800',     'bg-gray-400'],
    ];

    // ── Relations ──────────────────────────────────────────────────────────
    public function program()
    {
        return $this->belongsTo(EduProgram::class, 'program_id')->withTrashed();
    }

    public function citizen()
    {
        // Archived citizens stay visible on their old assistance records.
        return $this->belongsTo(Citizen::class, 'citizen_id')->withoutGlobalScope('active');
    }

    /** Checklist items the student has submitted. */
    public function submitted()
    {
        return $this->belongsToMany(EduRequirement::class, 'eb_edu_application_requirements', 'application_id', 'requirement_id')
            ->withPivot('checked_by')->withTimestamps();
    }

    public function releases()
    {
        return $this->hasMany(EduRelease::class, 'application_id')->orderByDesc('released_on')->orderByDesc('id');
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Scopes ─────────────────────────────────────────────────────────────
    public function scopeSearch($q, ?string $term)
    {
        $term = trim((string) $term);
        if ($term === '') return $q;
        return $q->where(function ($w) use ($term) {
            $w->where('school_name', 'like', "%{$term}%")
              ->orWhere('course', 'like', "%{$term}%")
              ->orWhereHas('citizen', fn ($c) => $c->searchName($term));
        });
    }

    /** Citizens living in this zone (eb_address id). */
    public function scopeInZone($q, $zoneId)
    {
        return $q->whereIn($q->getModel()->getTable() . '.citizen_id', \Illuminate\Support\Facades\DB::table('eb_citizen')->select('id')->where('address', (int) $zoneId));
    }

    protected static function booted(): void
    {
        // Zone-limited accounts only see students living in their zones.
        static::addGlobalScope(\App\Support\ZoneAccess::SCOPE, \App\Support\ZoneAccess::byCitizenColumn('citizen_id'));
    }

    // ── Helpers ────────────────────────────────────────────────────────────
    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst((string) $this->status);
    }

    public function statusTone(): string
    {
        return self::STATUSES[$this->status][1] ?? 'gray';
    }

    public function levelLabel(bool $short = false): string
    {
        return ($short ? EduProgram::LEVELS_SHORT : EduProgram::LEVELS)[$this->level] ?? (string) $this->level;
    }

    public function locationLabel(): string
    {
        return self::locationLabels()[$this->school_location] ?? (string) $this->school_location;
    }

    public function studentName(): string
    {
        return $this->citizen?->full_name ?? 'Citizen #' . $this->citizen_id;
    }

    /**
     * Checklist progress against the program's requirements:
     * ['done' => 3, 'total' => 5, 'missing' => [names of required items not yet submitted]].
     * Expects program.requirements and submitted to be loaded (or loads them).
     */
    public function checklist(): array
    {
        $reqs = $this->program?->requirements ?? collect();
        $have = $this->submitted->pluck('id')->all();
        return [
            'done'    => $reqs->whereIn('id', $have)->count(),
            'total'   => $reqs->count(),
            'missing' => $reqs->where('is_required', true)->whereNotIn('id', $have)->pluck('name')->values()->all(),
        ];
    }

    public function isComplete(): bool
    {
        return empty($this->checklist()['missing']);
    }

    public function totalReleased(): float
    {
        return (float) ($this->relationLoaded('releases') ? $this->releases->sum('amount') : $this->releases()->sum('amount'));
    }
}
