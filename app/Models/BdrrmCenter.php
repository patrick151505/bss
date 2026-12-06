<?php

namespace App\Models;

use App\Support\ZoneAccess;
use Illuminate\Database\Eloquent\Model;

/** An evacuation center (school, covered court, chapel …), reused across incidents. */
class BdrrmCenter extends Model
{
    protected $table = 'eb_bdrrm_centers';

    protected $fillable = ['name', 'zone_id', 'address', 'capacity', 'contact_person', 'contact_number', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'capacity' => 'integer', 'zone_id' => 'integer'];

    public function zone()
    {
        return $this->belongsTo(Address::class, 'zone_id')->withoutGlobalScope(ZoneAccess::SCOPE);
    }

    public function incidents()
    {
        return $this->belongsToMany(BdrrmIncident::class, 'eb_bdrrm_incident_centers', 'center_id', 'incident_id');
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }
}
