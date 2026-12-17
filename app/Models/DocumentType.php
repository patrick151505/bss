<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentType extends Model
{
    protected $table = 'eb_document_types';

    /**
     * Preset colors offered when creating/editing a type. Chosen to be easy
     * to tell apart on charts and readable in light and dark mode.
     */
    public const PALETTE = [
        '#727cf5', // indigo
        '#0acf97', // green
        '#fa5c7c', // red
        '#ffbc00', // amber
        '#39afd1', // sky
        '#6b5eae', // purple
        '#fd7e14', // orange
        '#ff679b', // pink
        '#02a8b5', // teal
        '#8bc34a', // lime
        '#795548', // brown
        '#607d8b', // slate
        '#1e40af', // navy
        '#be185d', // raspberry
        '#a16207', // ochre
        '#9333ea', // violet
    ];

    protected $fillable = [
        'name',
        'short_name',
        'prefix',
        'color',
        'description',
        'is_paid',
        'fee',
        'fee_variable',
        'discounts',
        'requires_approval',
        'document_template_id',
        'document_template_version_id',
        'template_body',
        'allow_body_edit',
        'is_active',
        'sort_order',
        'allow_walkin',
        'allow_kiosk',
    ];

    protected $casts = [
        'is_paid'           => 'boolean',
        'requires_approval' => 'boolean',
        'allow_body_edit'   => 'boolean',
        'allow_walkin'      => 'boolean',
        'allow_kiosk'       => 'boolean',
        'is_active'         => 'boolean',
        'fee'               => 'decimal:2',
        'fee_variable'      => 'boolean',
        'discounts'         => 'array',
    ];

    /** Groups a document discount can be given to (besides citizen tags). */
    public const DISCOUNT_GROUPS = [
        'pwd'         => 'PWD',
        'senior'      => 'Senior citizen (60+)',
        'solo_parent' => 'Solo parent',
    ];

    /** The type's color, falling back to the primary color if none is set. */
    public function getBadgeColorAttribute(): string
    {
        return $this->color ?: '#727cf5';
    }

    /**
     * First preset color not used by another type; once the palette is
     * exhausted, a generated color that is also unused.
     */
    public static function nextAvailableColor(?int $exceptId = null): string
    {
        $used = static::query()
            ->when($exceptId, fn($q) => $q->where('id', '!=', $exceptId))
            ->whereNotNull('color')->pluck('color')
            ->map(fn($c) => strtolower($c))->all();

        foreach (self::PALETTE as $color) {
            if (! in_array($color, $used, true)) {
                return $color;
            }
        }

        for ($i = count(self::PALETTE); ; $i++) {
            $color = self::generatedColor($i);
            if (! in_array($color, $used, true)) {
                return $color;
            }
        }
    }

    /** A distinct hue for index $i (golden-angle spacing), as #rrggbb. */
    public static function generatedColor(int $i): string
    {
        $h = fmod($i * 137.508, 360) / 360;
        [$s, $l] = [0.62, 0.52];
        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;
        $rgb = array_map(function ($t) use ($p, $q) {
            $t = $t < 0 ? $t + 1 : ($t > 1 ? $t - 1 : $t);
            $v = $t < 1 / 6 ? $p + ($q - $p) * 6 * $t
               : ($t < 1 / 2 ? $q
               : ($t < 2 / 3 ? $p + ($q - $p) * (2 / 3 - $t) * 6 : $p));
            return sprintf('%02x', (int) round($v * 255));
        }, [$h + 1 / 3, $h, $h - 1 / 3]);

        return '#' . implode('', $rgb);
    }

    public function template()
    {
        return $this->belongsTo(DocumentTemplate::class, 'document_template_id');
    }

    public function pinnedVersion()
    {
        return $this->belongsTo(DocumentTemplateVersion::class, 'document_template_version_id');
    }

    public function fields()
    {
        return $this->hasMany(DocumentField::class)->orderBy('sort_order');
    }

    public function requests()
    {
        return $this->hasMany(DocumentRequest::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * The permission name that gates who may issue/request this document type,
     * e.g. "issue_document.5". Managed on the Roles page.
     */
    public function issuePermissionName(): string
    {
        return 'issue_document.' . $this->id;
    }

    /** Roles with this may issue every document type, including types added later. */
    public const ISSUE_ALL = 'issue_document.all';

    protected static function booted(): void
    {
        // Auto-create the per-type "issue" permission when a type is created.
        static::created(function (DocumentType $type) {
            \Spatie\Permission\Models\Permission::firstOrCreate([
                'name'       => $type->issuePermissionName(),
                'guard_name' => 'web',
            ]);
            // Ensure Super Admin keeps every permission.
            $sa = \Spatie\Permission\Models\Role::where('name', 'Super Admin')->first();
            $sa?->givePermissionTo($type->issuePermissionName());
        });

        // Clean up the permission when a type is deleted.
        static::deleted(function (DocumentType $type) {
            \Spatie\Permission\Models\Permission::where('name', $type->issuePermissionName())->delete();
        });
    }

    public function getFeeDisplayAttribute(): string
    {
        if (! $this->is_paid) return 'FREE';
        if ($this->fee_variable) return (float) $this->fee > 0 ? 'Varies (usually ₱ ' . number_format($this->fee, 2) . ')' : 'Varies';
        return '₱ ' . number_format($this->fee, 2);
    }

    /** Discount rules, cleaned: [['who' => 'pwd'|'senior'|'solo_parent'|'tag:5', 'percent' => 1..100, 'label' => 'PWD'], …] */
    public function discountRules(): array
    {
        $tagNames = null;
        return collect($this->discounts ?? [])
            ->filter(fn ($d) => is_array($d) && ! empty($d['who']) && (int) ($d['percent'] ?? 0) > 0)
            ->map(function ($d) use (&$tagNames) {
                $who = (string) $d['who'];
                if (str_starts_with($who, 'tag:')) {
                    $tagNames ??= Tag::pluck('name', 'id');
                    $name = $tagNames[(int) substr($who, 4)] ?? null;
                    if ($name === null) return null;            // tag was deleted
                    $label = $name;
                } elseif (isset(self::DISCOUNT_GROUPS[$who])) {
                    $label = self::DISCOUNT_GROUPS[$who] === 'Senior citizen (60+)' ? 'Senior citizen' : self::DISCOUNT_GROUPS[$who];
                } else {
                    return null;
                }
                return ['who' => $who, 'percent' => min(100, (int) $d['percent']), 'label' => $label];
            })
            ->filter()->values()->all();
    }

    /** "PWD 20% · Senior citizen free": the discounts in a short line. */
    public function discountSummary(): string
    {
        return collect($this->discountRules())
            ->map(fn ($r) => $r['label'] . ' ' . ($r['percent'] >= 100 ? 'free' : $r['percent'] . '%'))
            ->implode(' · ');
    }

    /** The biggest discount this person qualifies for: ['percent' => 20, 'label' => 'PWD'] or null. */
    public function discountFor(?Citizen $citizen): ?array
    {
        if (! $citizen || ! $this->is_paid) return null;
        $rules = $this->discountRules();
        if (! $rules) return null;

        $tagIds = null;
        $best = null;
        foreach ($rules as $r) {
            $applies = match (true) {
                $r['who'] === 'pwd'         => (int) $citizen->is_pwd === 1,
                $r['who'] === 'solo_parent' => (int) $citizen->is_soloparents === 1,
                $r['who'] === 'senior'      => $citizen->bday && $citizen->bday->age >= 60,
                default                     => in_array((int) substr($r['who'], 4),
                                                   $tagIds ??= $citizen->tags()->pluck('eb_tags.id')->map(fn ($v) => (int) $v)->all(), true),
            };
            if ($applies && (! $best || $r['percent'] > $best['percent'])) {
                $best = ['percent' => $r['percent'], 'label' => $r['label']];
            }
        }
        return $best;
    }

    /**
     * What this person pays: the fee (or, for a fee that varies, $amount), less their biggest discount.
     * A request that ends at ₱0 is free (no OR number needed).
     * Returns the request columns: is_paid, fee, base_fee, discount_percent, discount_label.
     */
    public function pricing(?Citizen $citizen, $amount = null): array
    {
        if (! $this->is_paid) {
            return ['is_paid' => false, 'fee' => 0, 'base_fee' => null, 'discount_percent' => null, 'discount_label' => null];
        }
        $base = round((float) ($this->fee_variable && $amount !== null && $amount !== '' ? $amount : $this->fee), 2);
        $disc = $base > 0 ? $this->discountFor($citizen) : null;
        $fee  = $disc ? round($base * (100 - $disc['percent']) / 100, 2) : $base;

        return [
            'is_paid'          => $fee > 0,
            'fee'              => $fee,
            'base_fee'         => $base,
            'discount_percent' => $disc['percent'] ?? null,
            'discount_label'   => $disc['label'] ?? null,
        ];
    }

    /**
     * Reserve the next sequential control number for this document type.
     * The sequence is per-type: BRG-00001, BRG-00002 … are independent of
     * other document types. Uses a locked read inside a transaction so two
     * simultaneous requests can't grab the same number.
     */
    public function allocateNextNumber(): int
    {
        return \Illuminate\Support\Facades\DB::transaction(function () {
            $last = DocumentRequest::where('document_type_id', $this->id)
                ->lockForUpdate()
                ->max('doc_number');

            return (int) $last + 1;
        });
    }

    /** The number the next request of this type will most likely get (for previews; reserves nothing). */
    public function peekNextNumber(): int
    {
        return (int) DocumentRequest::where('document_type_id', $this->id)->max('doc_number') + 1;
    }

    /**
     * Format a sequence number into the display control number, e.g.
     * "BRG-00001". Falls back to a plain padded number when no prefix is set.
     */
    public function formatDocNumber(?int $number): string
    {
        if ($number === null) {
            return '';
        }

        $padded = str_pad((string) $number, 5, '0', STR_PAD_LEFT);

        return $this->prefix
            ? $this->prefix . '-' . $padded
            : $padded;
    }
}
