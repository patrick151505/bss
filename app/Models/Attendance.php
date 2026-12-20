<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One attendance, e.g. "Employee Attendance" or "Tanod Duty": who may Time In
 * and Time Out at the kiosk, and from / until which date. A citizen is
 * included when they meet every condition set: tags (any/all, expired tags
 * never count), flags (PWD, solo parent, voter, senior = 60+) and an age range.
 *
 * Duty hours (optional): start / end time, grace minutes and duty days. A first
 * Time In of a duty day after start + grace is late (minutes counted from the
 * start); a last Time Out before the end is undertime; a duty day with no Time In
 * is absent. All of it is worked out from the time logs (see AttendanceDuty).
 */
class Attendance extends Model
{
    protected $table = 'eb_attendances';

    protected $fillable = ['name', 'description', 'tag_ids', 'tag_match', 'flags', 'age_min', 'age_max', 'starts_on', 'ends_on', 'is_active', 'created_by',
        'duty_start', 'duty_end', 'grace_minutes', 'duty_days'];

    protected $casts = [
        'tag_ids'   => 'array',
        'flags'     => 'array',
        'age_min'   => 'integer',
        'age_max'   => 'integer',
        'starts_on' => 'date',
        'ends_on'   => 'date',
        'is_active' => 'boolean',
        'grace_minutes' => 'integer',
        'duty_days'     => 'array',
    ];

    /** ISO weekday => short name */
    public const DAYS = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

    public const WEEKDAYS = [1, 2, 3, 4, 5];

    public const FLAGS = [
        'pwd'         => 'PWD',
        'solo_parent' => 'Solo parent',
        'voter'       => 'Voter',
        'senior'      => 'Senior citizen (60+)',
    ];

    public const SENIOR_AGE = 60;

    /** state => [label, pill classes, dot class] */
    public const STATES = [
        'open'      => ['Open', 'bg-green-100 text-green-800 dark:bg-green-500/20 dark:text-green-300', 'bg-green-400'],
        'scheduled' => ['Starts soon', 'bg-primary/25 text-sky-800 dark:text-sky-300', 'bg-primary'],
        'ended'     => ['Ended', 'bg-yellow-100 text-yellow-800 dark:bg-yellow-500/20 dark:text-yellow-300', 'bg-yellow-400'],
        'inactive'  => ['Inactive', 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300', 'bg-gray-400'],
    ];

    public function logs()
    {
        return $this->hasMany(AttendanceLog::class, 'attendance_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Switched on (dates not checked). */
    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** People can Time In today: active, started, not ended. */
    public function scopeOpenToday(Builder $q): Builder
    {
        $today = today()->toDateString();

        return $q->active()
            ->where(fn ($w) => $w->whereNull('starts_on')->orWhere('starts_on', '<=', $today))
            ->where(fn ($w) => $w->whereNull('ends_on')->orWhere('ends_on', '>=', $today));
    }

    /** open | scheduled | ended | inactive */
    public function state(): string
    {
        if (! $this->is_active) {
            return 'inactive';
        }
        if ($this->starts_on && $this->starts_on->gt(today())) {
            return 'scheduled';
        }
        if ($this->ends_on && $this->ends_on->lt(today())) {
            return 'ended';
        }

        return 'open';
    }

    public function stateInfo(): array
    {
        return self::STATES[$this->state()];
    }

    public function isOpenToday(): bool
    {
        return $this->state() === 'open';
    }

    /** "Dec 01, 2026 – Mar 31, 2027", "From Dec 01, 2026 · no end date", "Until Mar 31, 2027", "No end date". */
    public function periodText(): string
    {
        $f = fn ($d) => $d->format('M d, Y');
        if ($this->starts_on && $this->ends_on) {
            return $f($this->starts_on).' – '.$f($this->ends_on);
        }
        if ($this->starts_on) {
            return 'From '.$f($this->starts_on).' · no end date';
        }
        if ($this->ends_on) {
            return 'Until '.$f($this->ends_on);
        }

        return 'No end date';
    }

    public function tagIds(): array
    {
        return array_values(array_map('intval', $this->tag_ids ?? []));
    }

    public function flagList(): array
    {
        return array_values(array_intersect(array_keys(self::FLAGS), $this->flags ?? []));
    }

    public function hasConditions(): bool
    {
        return $this->tagIds() || $this->flagList() || $this->age_min !== null || $this->age_max !== null;
    }

    /** Does this citizen meet every condition? $tagIds: the citizen's tags still in force. */
    public function matches(Citizen $c, ?array $tagIds = null): bool
    {
        if (! $this->hasConditions()) {
            return false; // no conditions would let everyone in
        }

        $want = $this->tagIds();
        if ($want) {
            $have = $tagIds ?? $c->tags()->pluck('eb_tags.id')->map(fn ($i) => (int) $i)->all();
            $hits = count(array_intersect($want, $have));
            if ($this->tag_match === 'all' ? $hits < count($want) : $hits === 0) {
                return false;
            }
        }

        $age = $c->age;
        foreach ($this->flagList() as $flag) {
            $ok = match ($flag) {
                'pwd'         => (int) $c->is_pwd === 1,
                'solo_parent' => (int) $c->is_soloparents === 1,
                'voter'       => (int) $c->voters === 1,
                'senior'      => $age !== null && $age >= self::SENIOR_AGE,
                default       => false,
            };
            if (! $ok) {
                return false;
            }
        }

        if ($this->age_min !== null && ($age === null || $age < $this->age_min)) {
            return false;
        }
        if ($this->age_max !== null && ($age === null || $age > $this->age_max)) {
            return false;
        }

        return true;
    }

    /** The citizens this attendance includes, as a query (the "N citizens" count). */
    public function citizenQuery(): Builder
    {
        $q = Citizen::query();
        if (! $this->hasConditions()) {
            return $q->whereRaw('1 = 0');
        }

        $want = $this->tagIds();
        if ($want) {
            $inForce = fn ($t) => $t->whereIn('eb_tags.id', $want)
                ->where(fn ($w) => $w->whereNull('eb_citizen_tag.expires_at')
                    ->orWhere('eb_citizen_tag.expires_at', '>=', now()->toDateString()));
            if ($this->tag_match === 'all') {
                $q->whereHas('allTags', $inForce, '>=', count($want));
            } else {
                $q->whereHas('allTags', $inForce);
            }
        }

        $flags = $this->flagList();
        if (in_array('pwd', $flags)) {
            $q->where('is_pwd', 1);
        }
        if (in_array('solo_parent', $flags)) {
            $q->where('is_soloparents', 1);
        }
        if (in_array('voter', $flags)) {
            $q->where('voters', 1);
        }

        $minAge = $this->age_min;
        if (in_array('senior', $flags)) {
            $minAge = max($minAge ?? 0, self::SENIOR_AGE);
        }
        if ($minAge !== null) {
            $q->whereNotNull('bday')->whereDate('bday', '<=', now()->subYears($minAge)->toDateString());
        }
        if ($this->age_max !== null) {
            // age <= max  ⇔  born after (today - (max+1) years)
            $q->whereNotNull('bday')->whereDate('bday', '>', now()->subYears($this->age_max + 1)->toDateString());
        }

        return $q;
    }

    // ── Duty hours ─────────────────────────────────────────────────────────

    public function hasSchedule(): bool
    {
        return (bool) $this->duty_start;
    }

    /** @return int[] ISO weekdays */
    public function dutyDays(): array
    {
        $days = array_values(array_intersect(array_keys(self::DAYS), array_map('intval', $this->duty_days ?? [])));

        return $days ?: self::WEEKDAYS;
    }

    public function isDutyDay(Carbon $day): bool
    {
        return $this->hasSchedule() && in_array($day->dayOfWeekIso, $this->dutyDays(), true);
    }

    public function dutyStartOn(Carbon $day): Carbon
    {
        return $day->copy()->setTimeFromTimeString($this->duty_start);
    }

    public function dutyEndOn(Carbon $day): ?Carbon
    {
        return $this->duty_end ? $day->copy()->setTimeFromTimeString($this->duty_end) : null;
    }

    /** Minutes late for the first Time In of a day (0 = on time, or not a duty day). Counted from the duty start once past the grace. */
    public function lateMinutes(Carbon $firstIn): int
    {
        if (! $this->isDutyDay($firstIn)) {
            return 0;
        }
        $start = $this->dutyStartOn($firstIn)->seconds(0);
        $in = $firstIn->copy()->seconds(0);

        return $in->gt($start->copy()->addMinutes((int) $this->grace_minutes)) ? (int) $start->diffInMinutes($in) : 0;
    }

    /** Minutes left early for the last Time Out of a duty day (0 = stayed until the end, or no end time). */
    public function undertimeMinutes(Carbon $lastOut, Carbon $day): int
    {
        $end = $this->isDutyDay($day) ? $this->dutyEndOn($day) : null;
        if (! $end || ! $lastOut->isSameDay($day)) {
            return 0;
        }
        $out = $lastOut->copy()->seconds(0);

        return $out->lt($end) ? (int) $out->diffInMinutes($end) : 0;
    }

    /** "Mon–Fri", "Mon, Wed, Fri", "Every day". */
    public function dutyDaysText(): string
    {
        $d = $this->dutyDays();
        if (count($d) === 7) {
            return 'Every day';
        }
        $runs = [];
        foreach ($d as $n) {
            if ($runs && end($runs)[1] === $n - 1) {
                $runs[count($runs) - 1][1] = $n;
            } else {
                $runs[] = [$n, $n];
            }
        }

        return implode(', ', array_map(fn ($r) => $r[1] - $r[0] >= 2 ? self::DAYS[$r[0]].'–'.self::DAYS[$r[1]]
            : ($r[0] === $r[1] ? self::DAYS[$r[0]] : self::DAYS[$r[0]].', '.self::DAYS[$r[1]]), $runs));
    }

    public static function timeText(?string $t): ?string
    {
        return $t ? Carbon::createFromTimeString($t)->format('g:i A') : null;
    }

    /** "8:00 AM – 5:00 PM · Mon–Fri · 15 min grace", or null when no duty hours are set. */
    public function scheduleText(): ?string
    {
        if (! $this->hasSchedule()) {
            return null;
        }
        $hours = self::timeText($this->duty_start).($this->duty_end ? ' – '.self::timeText($this->duty_end) : '');

        return $hours.' · '.$this->dutyDaysText().' · '.($this->grace_minutes ? "{$this->grace_minutes} min grace" : 'no grace');
    }

    /** Plain-language list of the conditions, e.g. "Tag: Tanod · Voter · Age 18–59". */
    public function conditionsText(): string
    {
        $parts = [];
        if ($ids = $this->tagIds()) {
            $names = Tag::whereIn('id', $ids)->orderBy('name')->pluck('name')->all();
            if ($names) {
                $parts[] = (count($names) > 1 ? ($this->tag_match === 'all' ? 'All tags: ' : 'Any tag: ') : 'Tag: ').implode(', ', $names);
            }
        }
        foreach ($this->flagList() as $f) {
            $parts[] = self::FLAGS[$f];
        }
        if ($this->age_min !== null && $this->age_max !== null) {
            $parts[] = "Age {$this->age_min}–{$this->age_max}";
        } elseif ($this->age_min !== null) {
            $parts[] = "Age {$this->age_min}+";
        } elseif ($this->age_max !== null) {
            $parts[] = "Age up to {$this->age_max}";
        }

        return $parts ? implode(' · ', $parts) : 'No conditions yet';
    }
}
