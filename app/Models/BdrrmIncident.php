<?php

namespace App\Models;

use App\Support\ZoneAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One disaster (typhoon, flood, fire …): the zones it affects, the open centers and the evacuees. */
class BdrrmIncident extends Model
{
    use SoftDeletes;

    protected $table = 'eb_bdrrm_incidents';

    protected $fillable = ['name', 'type', 'alert_level', 'started_at', 'ended_at', 'zones', 'description', 'status', 'created_by', 'updated_by'];

    protected $casts = ['started_at' => 'datetime', 'ended_at' => 'datetime', 'zones' => 'array'];

    const TYPES = [
        'typhoon'    => ['Typhoon', 'mgc_typhoon_line'],
        'flood'      => ['Flood', 'mgc_rain_line'],
        'fire'       => ['Fire', 'mgc_fire_line'],
        'earthquake' => ['Earthquake', 'mgc_building_4_line'],
        'landslide'  => ['Landslide', 'mgc_warning_line'],
        'other'      => ['Other', 'mgc_alert_line'],
    ];

    const STATUSES = [
        'active' => ['Active', 'red'],
        'closed' => ['Closed', 'gray'],
    ];

    public function centers()
    {
        return $this->belongsToMany(BdrrmCenter::class, 'eb_bdrrm_incident_centers', 'incident_id', 'center_id')->orderBy('name');
    }

    public function evacuees()
    {
        return $this->hasMany(BdrrmEvacuee::class, 'incident_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type][0] ?? ucfirst($this->type);
    }

    public function typeIcon(): string
    {
        return self::TYPES[$this->type][1] ?? 'mgc_alert_line';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst($this->status);
    }

    public function statusTone(): string
    {
        return self::STATUSES[$this->status][1] ?? 'gray';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** Affected zone ids (empty = every zone). */
    public function zoneIds(): array
    {
        return array_values(array_map('intval', $this->zones ?? []));
    }

    public function zoneNames(): string
    {
        $ids = $this->zoneIds();
        return $ids ? Address::withoutGlobalScope(ZoneAccess::SCOPE)->whereIn('id', $ids)->orderBy('description')->pluck('description')->implode(', ') : 'All zones';
    }
}
