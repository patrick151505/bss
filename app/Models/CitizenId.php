<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CitizenId extends Model
{
    protected $table = 'eb_citizen_ids';

    protected $fillable = ['citizen_id', 'generated_by', 'valid_until', 'sig_front'];

    protected $casts = ['valid_until' => 'date'];

    public function citizen()
    {
        return $this->belongsTo(Citizen::class, 'citizen_id');
    }

    public function generatedBy()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    /**
     * Build the placeholder => value map used to fill an ID template.
     * This is the single source of truth for both the printed ID and the
     * designer's live preview, so what you design is what prints.
     *
     * $dateIssued / $validUntil default to "now" and "now+2y" for previewing
     * a citizen who doesn't have an actual ID record yet.
     */
    /** Other names staff naturally type for a placeholder. */
    public const PLACEHOLDER_ALIASES = [
        'barangay' => 'brgy_name',
        'brgy'     => 'brgy_name',
        'city'     => 'municipality',
        'town'     => 'municipality',
    ];

    /**
     * Fill {{placeholders}} in a template. Capitals and spaces inside the
     * braces don't matter ({{Municipality}}, {{ address }}), and the aliases
     * above work too. Unknown tags are left as typed.
     */
    public static function fillPlaceholders(string $html, array $vals): string
    {
        return preg_replace_callback('/\{\{\s*([A-Za-z0-9_]+)\s*\}\}/', function ($m) use ($vals) {
            $key = strtolower($m[1]);
            $key = self::PLACEHOLDER_ALIASES[$key] ?? $key;
            return array_key_exists($key, $vals) ? (string) $vals[$key] : $m[0];
        }, $html);
    }

    public static function placeholderValues(
        Citizen $c,
        ?\Carbon\Carbon $dateIssued = null,
        ?\Carbon\Carbon $validUntil = null,
        string $dateFormat = 'M d, Y'
    ): array {
        $setting = Setting::instance();

        $lname   = mb_strtoupper($c->lname ?? '');
        $fname   = $c->fname ?? '';
        $mname   = $c->mname ?? '';
        $suffix  = $c->suffix ?? '';
        $midInit = $mname ? mb_strtoupper(mb_substr($mname, 0, 1)) . '.' : '';

        $fullNameFormal = trim(($lname ? $lname . ',' : '') . ' '
            . trim(implode(' ', array_filter([$fname, $midInit, $suffix]))));
        $fullNamePlain  = trim(implode(' ', array_filter([$fname, $midInit, $lname, $suffix])));

        $profile  = $c->profile ? asset(str_replace('public/', 'storage/', $c->profile)) : null;
        $photoUrl = $profile ?? 'https://ui-avatars.com/api/?name=' . urlencode($fullNamePlain) . '&size=200&background=94a3b8&color=fff';

        $qrValue = $c->qrcode ?? $setting->formatCitizenId($c->id);

        // Sector placeholders print their label only when it applies, else nothing.
        $sectors = array_filter([
            'pwd'         => $c->is_pwd ? 'PWD' : '',
            'solo_parent' => $c->is_soloparents ? 'SOLO PARENT' : '',
            'senior'      => ($c->age ?? 0) >= 60 ? 'SENIOR CITIZEN' : '',
        ]);

        return [
            'full_name'       => mb_strtoupper($fullNameFormal),
            'fname'           => $fname,
            'lname'           => $lname,
            'mname'           => $mname,
            'suffix'          => $suffix,
            'id_no'           => $setting->formatCitizenId($c->id),
            'qrcode_value'    => $qrValue,
            'bday'            => $c->bday?->format($dateFormat) ?? '—',
            'bplace'          => $c->bplace ?: '—',
            'gender'          => $c->gender === null ? '—' : ((int) $c->gender === 1 ? 'Male' : 'Female'),
            'civil_status'    => trim((string) $c->civilStatus?->description) ?: '—',
            'address'         => $c->full_address ?: '—',
            'contact'         => $c->contact ?? '—',
            'since'           => $c->year_stay?->format('Y') ?? '—',
            'valid_until'     => ($validUntil ?? now()->addYears(2))->format($dateFormat),
            'date_issued'     => ($dateIssued ?? now())->format($dateFormat),
            'precinct_no'     => $c->pricinct_no ?: '—',   // note: column typo `pricinct_no`
            'brgy_name'       => $setting->barangay_name ?? 'BARANGAY',
            'municipality'    => $setting->municipality ?? '',
            'province'        => $setting->province ?? '',
            'captain'         => $setting->captain_name ?? '—',
            'captain_pos'     => $setting->captain_position ?: 'Barangay Captain',
            // Captain's e-signature from Settings, sized to the item's width on the card.
            'captain_signature' => self::captainSignatureImg($setting),
            'ic_name'         => $c->ic_fullname ?? '—',
            'ic_contact'      => $c->ic_contact ?? '—',
            'ic_relationship' => $c->ic_relationship ?? '—',
            'ic_address'      => $c->ic_address ?? '—',
            'pwd'             => $sectors['pwd'] ?? '',
            'solo_parent'     => $sectors['solo_parent'] ?? '',
            'senior'          => $sectors['senior'] ?? '',
            'sectors'         => implode(' · ', $sectors),
            'photo_url'       => $photoUrl,
            'qr_url'          => \App\Support\Qr::svgDataUri($qrValue, 200),
        ]
        // Fields the barangay added to citizens (Settings → Citizen Fields).
        + \App\Support\CitizenCustomFields::placeholders($c, $dateFormat)
        // Each date also as {{tag_short}} / {{tag_long}}, for items set to their own date format in the designer.
        + self::dateVariants(self::rawDates($c, $dateIssued, $validUntil));
    }

    /** The captain's uploaded signature as an <img> that fills its box width; empty when none is set. */
    public static function captainSignatureImg(?Setting $setting = null): string
    {
        $path = ($setting ?? Setting::instance())->captain_signature;
        if (! $path) {
            return '';
        }

        return '<img src="' . e(asset('storage/' . str_replace('public/', '', $path))) . '"'
             . ' style="display:block;width:100%;height:auto;object-fit:contain;" alt="Captain signature">';
    }

    /** Tags on the card that hold a date (built-in ones and date fields added in Citizen Fields). */
    public static function dateTags(): array
    {
        return array_merge(['bday', 'valid_until', 'date_issued'],
            \App\Support\CitizenCustomFields::all()->where('type', 'date')->pluck('key')->all());
    }

    /** tag_short => "Dec 08, 2026", tag_long => "December 08, 2026" for every date tag ("—" when blank). */
    private static function dateVariants(array $raw): array
    {
        $out = [];
        foreach (self::dateTags() as $tag) {
            $d = isset($raw[$tag]) ? \Carbon\Carbon::parse($raw[$tag]) : null;
            foreach (CitizenIdTemplate::DATE_FORMATS as $key => [, $fmt]) {
                $out["{$tag}_{$key}"] = $d ? $d->format($fmt) : '—';
            }
        }
        return $out;
    }

    /**
     * The dates on the card as Y-m-d, so the designer can show them in the style picked there
     * before it is saved: tag => date.
     */
    public static function rawDates(Citizen $c, ?\Carbon\Carbon $dateIssued = null, ?\Carbon\Carbon $validUntil = null): array
    {
        $out = [
            'bday'        => $c->bday?->toDateString(),
            'valid_until' => ($validUntil ?? now()->addYears(2))->toDateString(),
            'date_issued' => ($dateIssued ?? now())->toDateString(),
        ];
        $vals = $c->custom_fields ?? [];
        foreach (\App\Support\CitizenCustomFields::all() as $f) {
            if ($f->type === 'date' && ! empty($vals[$f->key])) {
                $out[$f->key] = rescue(fn () => \Carbon\Carbon::parse($vals[$f->key])->toDateString(), null, false);
            }
        }
        return array_filter($out);
    }

    protected static function booted(): void
    {
        // Zone-limited accounts only see records of citizens in their zones.
        static::addGlobalScope(\App\Support\ZoneAccess::SCOPE, \App\Support\ZoneAccess::byCitizenColumn('citizen_id'));
    }
}
