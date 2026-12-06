<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An Education Assistance program (scholarship / educational assistance):
 * a fixed amount per release, an optional number of slots, the school levels
 * it covers and a checklist of requirements students must submit.
 */
class EduProgram extends Model
{
    use SoftDeletes;

    protected $table = 'eb_edu_programs';

    protected $fillable = [
        'name', 'school_year', 'term', 'amount', 'slots', 'levels', 'description', 'status',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'slots'  => 'integer',
        'levels' => 'array',
    ];

    const LEVELS = [
        'elementary' => 'Elementary',
        'jhs'        => 'Junior High School',
        'shs'        => 'Senior High School',
        'college'    => 'College',
        'vocational' => 'Vocational / TESDA',
    ];

    /** Short labels for tight spaces (tables, charts). */
    const LEVELS_SHORT = [
        'elementary' => 'Elementary',
        'jhs'        => 'JHS',
        'shs'        => 'SHS',
        'college'    => 'College',
        'vocational' => 'Vocational',
    ];

    const TERMS = ['Whole year', '1st Semester', '2nd Semester', 'Summer'];

    /** status => [label, tone] */
    const STATUSES = [
        'open'     => ['Open',     'green'],
        'closed'   => ['Closed',   'yellow'],
        'finished' => ['Finished', 'gray'],
    ];

    /** Statuses of beneficiaries that take up a slot. */
    const SLOT_STATUSES = ['approved', 'released'];

    // ── Relations ──────────────────────────────────────────────────────────
    public function requirements()
    {
        return $this->hasMany(EduRequirement::class, 'program_id')->orderBy('sort_order')->orderBy('id');
    }

    public function applications()
    {
        return $this->hasMany(EduApplication::class, 'program_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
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

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    /** "SY 2026-2027 · 1st Semester" */
    public function period(): string
    {
        return collect([$this->school_year ? 'SY ' . $this->school_year : null, $this->term])->filter()->implode(' · ');
    }

    /** Levels this program covers, as labels. */
    public function levelLabels(bool $short = false): array
    {
        $map = $short ? self::LEVELS_SHORT : self::LEVELS;
        return collect($this->levels ?? [])->map(fn ($l) => $map[$l] ?? $l)->values()->all();
    }

    /** Beneficiaries taking up a slot (approved or already released). Not limited by zone. */
    public function slotsUsed(): int
    {
        return EduApplication::withoutGlobalScope(\App\Support\ZoneAccess::SCOPE)
            ->where('program_id', $this->id)->whereIn('status', self::SLOT_STATUSES)->count();
    }

    /** Slots left, or null when the program has no limit. */
    public function slotsLeft(): ?int
    {
        return $this->slots === null ? null : max(0, $this->slots - $this->slotsUsed());
    }

    public function scopeOrdered($q)
    {
        return $q->orderByRaw("FIELD(status, 'open', 'closed', 'finished')")->orderByDesc('school_year')->orderByDesc('id');
    }
}
