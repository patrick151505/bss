<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentPurpose extends Model
{
    protected $table = 'eb_document_purposes';

    protected $fillable = [
        'name',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * The order chosen on the Purposes page: A–Z (default) or the manual
     * drag-and-drop order. Used everywhere the Purpose list is offered.
     */
    public function scopeOrdered($query)
    {
        if (self::manualOrder()) {
            $query->orderBy('sort_order');
        }
        return $query->orderBy('name');
    }

    public static function manualOrder(): bool
    {
        return Setting::instance()->purpose_sort === 'manual';
    }
}
