<?php

namespace App\Support;

use App\Models\Citizen;
use App\Models\CitizenCustomField;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Fields the barangay added to the citizen forms. Values live on eb_citizen.custom_fields
 * ({key: value}); each field's key is also its placeholder tag on documents and Barangay IDs.
 */
class CitizenCustomFields
{
    /** Tags already used by documents / IDs (and other names that would be confusing). */
    const RESERVED = [
        // documents
        'fullname', 'firstname', 'middlename', 'lastname', 'suffix', 'gender', 'civil_status', 'birthday', 'birthplace',
        'age', 'address', 'contact', 'email', 'occupation', 'year_stay', 'qrcode', 'profile_photo', 'profile_photo_link',
        'date_day', 'date_day_th', 'date_month', 'date_year', 'date_full', 'expiry_3months', 'expiry_6months', 'expiry_1year',
        'brgy_name', 'city', 'province', 'captain', 'captain_position', 'captain_signature', 'issued_by', 'or_number', 'doc_number', 'purpose',
        'remarks', 'care_of', 'care_of_address',
        // Barangay IDs
        'full_name', 'fname', 'lname', 'mname', 'id_no', 'qrcode_value', 'bday', 'bplace', 'since', 'valid_until', 'date_issued',
        'precinct_no', 'municipality', 'captain_pos', 'ic_name', 'ic_contact', 'ic_relationship', 'ic_address',
        'pwd', 'solo_parent', 'senior', 'sectors', 'photo_url', 'qr_url',
        // other
        'id', 'custom', 'custom_fields', 'name', 'zone', 'photo', 'signature',
    ];

    private static ?Collection $memo = null;

    /** Active fields, in order. Empty before the migration has run. */
    public static function all(): Collection
    {
        if (self::$memo === null) {
            self::$memo = Schema::hasTable('eb_citizen_custom_fields')
                ? CitizenCustomField::where('is_active', true)->ordered()->get()
                : collect();
        }
        return self::$memo;
    }

    public static function flush(): void
    {
        self::$memo = null;
    }

    /** Fields shown on a form: 'citizen' (Add / Edit) or 'minor' (Register Minor). */
    public static function forForm(string $form = 'citizen'): Collection
    {
        return self::all()->filter(fn ($f) => $form !== 'minor' || $f->on_minor)->values();
    }

    /** Is this key free to use for a new field? */
    public static function keyTaken(string $key, ?int $ignoreId = null): bool
    {
        if (in_array($key, self::RESERVED, true)) return true;
        if (in_array($key, Schema::getColumnListing('eb_citizen'), true)) return true;
        return CitizenCustomField::where('key', $key)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists();
    }

    /** Validation rules for custom[key] on the given form. */
    public static function rules(string $form = 'citizen'): array
    {
        $rules = [];
        foreach (self::forForm($form) as $f) {
            $r = [$f->is_required ? 'required' : 'nullable'];
            $r = array_merge($r, match ($f->type) {
                'number'   => ['numeric'],
                'date'     => ['date'],
                'select'   => ['string', Rule::in($f->options ?? [])],
                'yesno'    => ['in:0,1'],
                'textarea' => ['string', 'max:2000'],
                default    => ['string', 'max:255'],
            });
            $rules["custom.{$f->key}"] = $r;
        }
        return $rules;
    }

    /** "Blood type is required" instead of "custom.blood_type is required". */
    public static function attributes(string $form = 'citizen'): array
    {
        return self::forForm($form)->mapWithKeys(fn ($f) => ["custom.{$f->key}" => $f->label])->all();
    }

    /**
     * The values to save: the posted answers for this form's fields, on top of what the
     * citizen already has (values of hidden fields, or fields not on this form, are kept).
     */
    public static function values(Request $request, string $form = 'citizen', ?Citizen $citizen = null): ?array
    {
        $out = $citizen?->custom_fields ?? [];
        $posted = (array) $request->input('custom', []);
        foreach (self::forForm($form) as $f) {
            $v = $posted[$f->key] ?? null;
            $v = is_string($v) ? trim($v) : $v;
            if ($v === null || $v === '') {
                unset($out[$f->key]);
                continue;
            }
            $out[$f->key] = match ($f->type) {
                'date'  => Carbon::parse($v)->toDateString(),
                'yesno' => (int) $v,
                default => (string) $v,
            };
        }
        return $out ?: null;
    }

    /** One value as staff read it. $dateFormat: 'F d, Y' on documents, 'M d, Y' elsewhere. */
    public static function display(CitizenCustomField $f, $value, string $dateFormat = 'M d, Y'): string
    {
        if ($value === null || $value === '') return '';
        return match ($f->type) {
            'date'  => rescue(fn () => Carbon::parse($value)->format($dateFormat), (string) $value, false),
            'yesno' => (int) $value === 1 ? 'Yes' : 'No',
            default => (string) $value,
        };
    }

    /** label => value for every active field (empty values included), for the profile page. */
    public static function forDisplay(Citizen $c): array
    {
        $vals = $c->custom_fields ?? [];
        return self::all()->mapWithKeys(fn ($f) => [$f->label => self::display($f, $vals[$f->key] ?? null)])->all();
    }

    /** key => value for placeholders (documents and Barangay IDs). Blank when the citizen has no answer. */
    public static function placeholders(?Citizen $c, string $dateFormat = 'F d, Y'): array
    {
        $vals = $c?->custom_fields ?? [];
        return self::all()->mapWithKeys(fn ($f) => [$f->key => self::display($f, $vals[$f->key] ?? null, $dateFormat)])->all();
    }

    /** A made-up value for the ID designer preview. */
    public static function sample(CitizenCustomField $f): string
    {
        return match ($f->type) {
            'date'   => 'Jan 15, 2026',
            'yesno'  => 'Yes',
            'number' => '123',
            'select' => (string) (($f->options ?? [])[0] ?? $f->label),
            default  => $f->label,
        };
    }
}
