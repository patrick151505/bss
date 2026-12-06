<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    protected $table = 'eb_address';

    public $timestamps = false;

    protected $fillable = [
        'description',
        'is_subd',
        'rules_required',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_subd'   => 'integer',
        'is_active' => 'boolean',
    ];

    public function citizens()
    {
        return $this->hasMany(Citizen::class, 'address');
    }

    /** Zones in the order set on Settings → Zones (drag and drop), then by name. */
    public function scopeOrdered($query)
    {
        return $query->orderBy($this->qualifyColumn('sort_order'))->orderBy($this->qualifyColumn('description'));
    }

    protected static function booted(): void
    {
        // A new zone goes to the end of the list.
        static::creating(function (Address $a) {
            if (! $a->sort_order) {
                $a->sort_order = (int) static::withoutGlobalScopes()->max('sort_order') + 1;
            }
        });

        // Zone-limited accounts only see their zones (Settings → Users).
        static::addGlobalScope(\App\Support\ZoneAccess::SCOPE, \App\Support\ZoneAccess::byZoneColumn('id'));
    }
}
