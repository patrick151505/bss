<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A field the barangay added to the citizen forms (Settings → Citizen Fields). */
class CitizenCustomField extends Model
{
    protected $table = 'eb_citizen_custom_fields';

    const TYPES = [
        'text'     => 'Short text',
        'textarea' => 'Long text',
        'number'   => 'Number',
        'date'     => 'Date',
        'select'   => 'Choice list',
        'yesno'    => 'Yes / No',
    ];

    protected $fillable = ['label', 'key', 'type', 'options', 'help', 'is_required', 'on_minor', 'is_active', 'sort_order'];

    protected $casts = [
        'options'     => 'array',
        'is_required' => 'boolean',
        'on_minor'    => 'boolean',
        'is_active'   => 'boolean',
        'sort_order'  => 'integer',
    ];

    public function scopeOrdered($q)
    {
        return $q->orderBy('sort_order')->orderBy('id');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
