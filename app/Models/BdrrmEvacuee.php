<?php

namespace App\Models;

use App\Support\ZoneAccess;
use Illuminate\Database\Eloquent\Model;

/**
 * Where one person is during an incident: inside a center, back home, safe with
 * relatives, missing … One row per person per incident (residents), or a
 * non-resident with a name, age and sex.
 */
class BdrrmEvacuee extends Model
{
    protected $table = 'eb_bdrrm_evacuees';

    protected $fillable = [
        'incident_id', 'citizen_id', 'family_id', 'household_id', 'zone_id', 'name', 'age', 'sex', 'origin', 'family_label',
        'center_id', 'status', 'checked_in_at', 'checked_out_at', 'is_pregnant', 'is_lactating', 'remarks', 'recorded_by', 'updated_by',
    ];

    protected $casts = [
        'checked_in_at'  => 'datetime',
        'checked_out_at' => 'datetime',
        'is_pregnant'    => 'boolean',
        'is_lactating'   => 'boolean',
    ];

    /** status => [label, dot-pill tone, accounted for?] */
    const STATUSES = [
        'inside'      => ['In evacuation center', 'green', true],
        'went_home'   => ['Back home', 'blue', true],
        'relatives'   => ['Safe with relatives / elsewhere', 'blue', true],
        'stayed_home' => ['Stayed home', 'gray', true],
        'injured'     => ['Injured / in hospital', 'orange', true],
        'missing'     => ['Missing', 'red', false],
        'deceased'    => ['Deceased', 'red', true],
    ];

    /** Statuses staff pick for someone who is not at the center (in this order). */
    const AWAY = ['relatives', 'stayed_home', 'went_home', 'injured', 'missing', 'deceased'];

    public function incident()
    {
        return $this->belongsTo(BdrrmIncident::class, 'incident_id')->withTrashed();
    }

    public function citizen()
    {
        return $this->belongsTo(Citizen::class, 'citizen_id')
            ->withoutGlobalScope('active')->withoutGlobalScope(ZoneAccess::SCOPE);
    }

    public function center()
    {
        return $this->belongsTo(BdrrmCenter::class, 'center_id');
    }

    public function zone()
    {
        return $this->belongsTo(Address::class, 'zone_id')->withoutGlobalScope(ZoneAccess::SCOPE);
    }

    public function household()
    {
        return $this->belongsTo(Household::class, 'household_id')->withoutGlobalScope(ZoneAccess::SCOPE);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isResident(): bool
    {
        return $this->citizen_id !== null;
    }

    public function displayName(): string
    {
        return $this->citizen_id ? ($this->citizen?->full_name ?? 'Unknown citizen') : (string) $this->name;
    }

    public function displayAge(): ?int
    {
        return $this->citizen_id ? $this->citizen?->age : $this->age;
    }

    /** 1 male, 2 female, null unknown. */
    public function displaySex(): ?int
    {
        $s = $this->citizen_id ? $this->citizen?->gender : $this->sex;
        return in_array((int) $s, [1, 2], true) ? (int) $s : null;
    }

    public function statusLabel(): string
    {
        $label = self::STATUSES[$this->status][0] ?? ucfirst($this->status);
        return $this->status === 'inside' && $this->center ? $this->center->name : $label;
    }

    public function statusTone(): string
    {
        return self::STATUSES[$this->status][1] ?? 'gray';
    }

    protected static function booted(): void
    {
        // Zone-limited accounts only see evacuees from their zones (non-residents: the center's zone).
        static::addGlobalScope(ZoneAccess::SCOPE, ZoneAccess::byZoneColumn('zone_id'));
    }
}
