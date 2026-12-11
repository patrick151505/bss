<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    protected $table = 'eb_tags';

    protected $fillable = ['name', 'color', 'description', 'expire_value', 'expire_unit', 'expire_date'];

    protected $casts = ['expire_value' => 'integer', 'expire_date' => 'date:Y-m-d'];

    /** How long a tag can last (Citizens → Tags → Ends after). */
    public const EXPIRE_UNITS = ['day' => 'day', 'week' => 'week', 'month' => 'month', 'year' => 'year'];

    /** Shown with each tag in pickers: whether it ends and its usual end date from today. */
    protected $appends = ['expires', 'expire_mode', 'expire_label', 'expire_text', 'default_expires_at'];

    /** Every citizen with this tag, ended or not (the counts on the Tags page). */
    public function citizens()
    {
        return $this->belongsToMany(Citizen::class, 'eb_citizen_tag', 'tag_id', 'citizen_id')
            ->withPivot('expires_at', 'created_at');
    }

    public function getExpiresAttribute(): bool
    {
        return $this->expire_mode !== 'never';
    }

    /** never | after (a set time from tagging) | date (one end date for everyone). */
    public function getExpireModeAttribute(): string
    {
        if ($this->expire_date) {
            return 'date';
        }
        return $this->expire_value > 0 && isset(self::EXPIRE_UNITS[$this->expire_unit]) ? 'after' : 'never';
    }

    /** "9 months", "until Jun 15, 2026" — or null when the tag does not end. */
    public function getExpireLabelAttribute(): ?string
    {
        return match ($this->expire_mode) {
            'date'  => 'until ' . $this->expire_date->format('M d, Y'),
            'after' => $this->expire_value . ' ' . \Illuminate\Support\Str::plural($this->expire_unit, $this->expire_value),
            default => null,
        };
    }

    /** "Ends after 9 months", "Ends on Jun 15, 2026" — for the Tags page. */
    public function getExpireTextAttribute(): ?string
    {
        return match ($this->expire_mode) {
            'date'  => 'Ends on ' . $this->expire_date->format('M d, Y'),
            'after' => 'Ends after ' . $this->expire_label,
            default => null,
        };
    }

    /** The usual end date when tagging on $from (today by default), as Y-m-d; null when it doesn't end. */
    public function defaultExpiry(?Carbon $from = null): ?Carbon
    {
        if (! $this->expires) {
            return null;
        }
        if ($this->expire_mode === 'date') {
            return $this->expire_date->copy();
        }
        $from = ($from ?? Carbon::today())->copy();
        return match ($this->expire_unit) {
            'day'   => $from->addDays($this->expire_value),
            'week'  => $from->addWeeks($this->expire_value),
            'month' => $from->addMonthsNoOverflow($this->expire_value),
            'year'  => $from->addYearsNoOverflow($this->expire_value),
        };
    }

    public function getDefaultExpiresAtAttribute(): ?string
    {
        return $this->defaultExpiry()?->toDateString();
    }
}
