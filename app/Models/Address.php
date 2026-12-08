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
        'field_types',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_subd'   => 'integer',
        'is_active' => 'boolean',
        'field_types' => 'array',
    ];

    /** Subdivision address parts (Settings → Zones): field => label. */
    const SUB_FIELDS = ['blk' => 'Block', 'lot' => 'Lot', 'phase' => 'Phase'];

    /** What a part accepts: numbers only (default) or letters and numbers. */
    const FIELD_TYPES = ['number' => 'Numbers only', 'text' => 'Letters and numbers'];

    /** Longest value a part can hold when letters are allowed (column size); it may be a street or building name. */
    const TEXT_MAX = ['blk' => 100, 'lot' => 100, 'phase' => 100];

    /** The label put before a part that starts with a number. */
    const PART_LABELS = ['blk' => 'Blk', 'lot' => 'Lot', 'phase' => 'Ph'];

    /**
     * How a Blk / Lot / Phase value reads in an address. Starting with a number it gets its
     * label ("4" → "Blk 4", "12-B" → "Lot 12-B", "2B" → "Ph 2B"); starting with a letter it is
     * shown as typed, as it is likely a street or name ("Sampaguita St.", "Bldg A") or already
     * says "Phase 2". $label overrides the label (e.g. 'Phase' on the profile).
     */
    public static function partText(string $field, $value, ?string $label = null): string
    {
        $v = trim((string) $value);
        if ($v === '') return '';
        $label ??= self::PART_LABELS[$field] ?? '';
        return preg_match('/^\d/', $v) ? trim("$label $v") : $v;
    }

    /** partText() for a phase ("1" → "Ph 1", "Sampaguita St." as typed). */
    public static function phaseText($value, string $prefix = 'Ph'): string
    {
        return self::partText('phase', $value, $prefix);
    }

    /** 'number' or 'text' for blk / lot / phase in this zone. */
    public function fieldType(string $field): string
    {
        return (($this->field_types ?? [])[$field] ?? 'number') === 'text' ? 'text' : 'number';
    }

    /** ['blk' => 'number', 'lot' => 'text', 'phase' => 'number'] — for the forms' data-types. */
    public function fieldTypes(): array
    {
        return collect(self::SUB_FIELDS)->map(fn ($l, $f) => $this->fieldType($f))->all();
    }

    /** The parts this zone makes required (from rules_required). */
    public function requiredFields(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->rules_required))));
    }

    /**
     * Validation for blk / lot / phase in this zone: required as set on the zone, and
     * numbers only (1–9999, phase 1–99) or up to 20 letters / numbers. Works without a zone.
     */
    public static function subFieldRules(?self $zone): array
    {
        $required = $zone && $zone->is_subd == 1 ? $zone->requiredFields() : [];
        $rules = [];
        foreach (array_keys(self::SUB_FIELDS) as $f) {
            $type = $zone ? $zone->fieldType($f) : 'number';
            $rules[$f] = array_merge(
                [in_array($f, $required, true) ? 'required' : 'nullable'],
                $type === 'text'
                    ? ['string', 'max:' . self::TEXT_MAX[$f], "regex:/^[\\pL\\pN][\\pL\\pN .,'#&\\/()-]*$/u"]
                    : ['integer', 'min:1', 'max:' . ($f === 'phase' ? 99 : 9999)]
            );
        }
        return $rules;
    }

    /** Friendly errors for subFieldRules(). */
    public static function subFieldMessages(): array
    {
        $m = [];
        foreach (self::SUB_FIELDS as $f => $label) {
            $m["$f.integer"] = "$label must be a number in this zone.";
            $m["$f.regex"]   = "$label must start with a letter or number and can only have letters, numbers, spaces and . , ' # & / ( ) -";
        }
        return $m;
    }

    /** A made-up address showing how this zone's parts look, e.g. "Blk 12A, Lot 4, Ph 2, KATAPATAN HOMES". */
    public function sampleAddress(): string
    {
        $sample = ['blk' => ['12', '12A'], 'lot' => ['4', '4-B'], 'phase' => ['2', '2B']];
        $parts = [];
        foreach (array_keys(self::SUB_FIELDS) as $f) {
            $parts[] = self::partText($f, $sample[$f][$this->fieldType($f) === 'text' ? 1 : 0]);
        }
        $parts[] = $this->description ?: 'SUBDIVISION';
        return implode(', ', $parts);
    }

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
