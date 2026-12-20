<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'eb_settings';

    protected $fillable = [
        'barangay_name',
        'address',
        'municipality',
        'province',
        'contact',
        'email',
        'logo',
        'municipal_logo',
        'captain_name',
        'captain_position',
        'captain_signature',
        'citizen_id_prefix',
        'citizen_id_digits',
        'id_validity',
        'blotter_paper_template_id',
        'blotter_paper_version_id',
        'inventory_paper_template_id',
        'inventory_paper_version_id',
        'fees_paper_template_id',
        'fees_paper_version_id',
        'health_paper_template_id',
        'health_paper_version_id',
        'income_enabled',
        'poverty_threshold',
        'citizen_field_rules',
        'purpose_sort',
        'kiosk_register',
        'kiosk_attendance',
        'kiosk_welcome',
        'kiosk_color',
        'auto_lock_minutes',
    ];

    protected $casts = [
        'citizen_field_rules' => 'array',
        'kiosk_register'      => 'boolean',
        'kiosk_attendance'    => 'boolean',
    ];

    /** Per-request memoized single settings row (avoids repeat queries). */
    protected static ?self $cachedInstance = null;

    public static function instance(): static
    {
        return static::$cachedInstance
            ??= static::firstOrCreate(['id' => 1], ['captain_position' => 'Barangay Captain']);
    }

    protected static function booted(): void
    {
        // Keep the memoized instance in sync after any settings change.
        static::saved(fn () => static::$cachedInstance = null);
    }

    public function formatCitizenId(int $id): string
    {
        $prefix = $this->citizen_id_prefix ?: 'EBT';
        $digits = max(1, (int) ($this->citizen_id_digits ?: 6));
        return $prefix . '-' . str_pad($id, $digits, '0', STR_PAD_LEFT);
    }

    /** Compute an ID's expiry from the barangay-wide validity setting. */
    public function idValidUntil(?\Carbon\Carbon $from = null): \Carbon\Carbon
    {
        $from = ($from ?? now())->copy();
        return match ($this->id_validity) {
            '6m'    => $from->addMonths(6),
            '1y'    => $from->addYear(),
            default => $from->addYears(2),   // '2y' or unset
        };
    }

    /**
     * Voter verifications made on or before this moment have expired — the
     * same length as the ID validity (a verification counted from $verifiedAt
     * runs out at idValidUntil($verifiedAt)).
     */
    public function verificationCutoff(): \Carbon\Carbon
    {
        return match ($this->id_validity) {
            '6m'    => now()->subMonths(6),
            '1y'    => now()->subYear(),
            default => now()->subYears(2),
        };
    }

    /** Human label for the current validity setting, e.g. "2 years". */
    public function idValidityLabel(): string
    {
        return match ($this->id_validity) {
            '6m'    => '6 months',
            '1y'    => '1 year',
            default => '2 years',
        };
    }

    /** "Barangay San Jose, Tagaytay City, Cavite": added after a resident's own address. */
    public function locality(): string
    {
        return collect([$this->barangay_name, $this->municipality, $this->province])
            ->map(fn ($v) => trim((string) $v))->filter()->implode(', ');
    }

    public function fullAddress(): string
    {
        return collect([
            $this->address,
            $this->municipality,
            $this->province,
        ])->filter()->implode(', ');
    }

    /** Ready-made colours offered in Settings → Kiosks (the custom picker allows any). */
    public const KIOSK_COLORS = [
        ''        => 'White',
        '#16803d' => 'Green',
        '#1d4ed8' => 'Blue',
        '#0f2a5c' => 'Navy',
        '#0f766e' => 'Teal',
        '#7f1d1d' => 'Maroon',
        '#b91c1c' => 'Red',
        '#c2410c' => 'Orange',
        '#6d28d9' => 'Purple',
        '#1f2937' => 'Charcoal',
    ];

    /**
     * CSS variables for the kiosk start screen top bar and welcome panel. Empty colour = white
     * glass with dark text; otherwise a gradient of the colour, with white or dark text,
     * whichever is easier to read on it.
     */
    public function kioskTheme(): array
    {
        $hex = $this->kiosk_color;
        if (! $hex || ! preg_match('/^#[0-9a-f]{6}$/i', $hex)) {
            return [
                '--kp-bg'      => 'linear-gradient(135deg, rgba(255,255,255,.93) 0%, rgba(248,250,252,.9) 100%)',
                '--kp-fg'      => '#0f172a',
                '--kp-line'    => 'rgba(15,23,42,.12)',
                '--kp-glow'    => 'rgba(255,255,255,.6)',
                '--kp-seal'    => '#e2e8f0',
                '--kp-tshadow' => 'none',
            ];
        }

        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
        $mix = fn (int $c, int $to, float $t) => (int) round($c + ($to - $c) * $t);
        $rgba = fn (array $c, float $a) => "rgba({$c[0]},{$c[1]},{$c[2]},{$a})";
        $light = [$mix($r, 255, .18), $mix($g, 255, .18), $mix($b, 255, .18)];
        $dark  = [$mix($r, 0, .15),   $mix($g, 0, .15),   $mix($b, 0, .15)];

        // Relative luminance (WCAG): light colours get dark text.
        $lin = fn (int $c) => ($v = $c / 255) <= .03928 ? $v / 12.92 : (($v + .055) / 1.055) ** 2.4;
        $lum = .2126 * $lin($r) + .7152 * $lin($g) + .0722 * $lin($b);
        $darkText = $lum > .45;

        return [
            '--kp-bg'      => 'linear-gradient(135deg, ' . $rgba($dark, .9) . ' 0%, ' . $rgba([$r, $g, $b], .86) . ' 55%, ' . $rgba($light, .88) . ' 100%)',
            '--kp-fg'      => $darkText ? '#0f172a' : '#ffffff',
            '--kp-line'    => $darkText ? 'rgba(15,23,42,.18)' : 'rgba(255,255,255,.35)',
            '--kp-glow'    => 'rgba(255,255,255,.22)',
            '--kp-seal'    => 'rgba(255,255,255,.9)',
            '--kp-tshadow' => $darkText ? 'none' : '0 2px 10px rgba(0,0,0,.25)',
        ];
    }
}
