<?php

namespace App\Support;

use App\Models\Citizen;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Before / after of a citizen edit, for the Activity Log: every editable field,
 * shown the way staff read it (zone and status names, Male / Female, Yes / No, dates).
 */
class CitizenChanges
{
    const LABELS = [
        'fname' => 'First name', 'mname' => 'Middle name', 'lname' => 'Last name', 'suffix' => 'Suffix',
        'gender' => 'Sex', 'civil_status' => 'Civil status', 'bday' => 'Birthday', 'bplace' => 'Birthplace',
        'citizenship' => 'Citizenship', 'occupation' => 'Occupation',
        'address' => 'Zone', 'no' => 'House no.', 'street' => 'Street', 'blk' => 'Block', 'lot' => 'Lot', 'phase' => 'Phase',
        'complete_address' => 'Complete address', 'year_stay' => 'Resident since', 'stay_since_birth' => 'Resident since birth',
        'owner_status' => 'House ownership', 'house_owner_name' => 'House owner',
        'contact' => 'Contact no.', 'email' => 'Email',
        'approval_status' => 'Approval status', 'is_active' => 'Status',
        'is_pwd' => 'PWD', 'is_soloparents' => 'Solo parent', 'voters' => 'Voter', 'pricinct_no' => 'Precinct no.', 'is_verify' => 'Verified',
        'ic_fullname' => 'Emergency contact', 'ic_relationship' => 'Emergency contact relation', 'ic_address' => 'Emergency contact address',
        'ic_contact' => 'Emergency contact no.', 'ic_email' => 'Emergency contact email',
        'note' => 'Note', 'profile' => 'Photo',
    ];

    /** Readable label for a logged field key (falls back to "Some Field" for other modules). */
    public static function label(string $key): string
    {
        if (str_starts_with($key, 'custom.')) {
            $k = substr($key, 7);
            return CitizenCustomFields::all()->firstWhere('key', $k)?->label
                ?? \App\Models\CitizenCustomField::where('key', $k)->value('label')
                ?? Str::headline($k);
        }
        return self::LABELS[$key] ?? Str::headline($key);
    }

    /** The citizen's editable fields as display text. Call before and after saving. */
    public static function snapshot(Citizen $c): array
    {
        $lookup = fn (string $table, $id) => $id ? (DB::table($table)->where('id', $id)->value('description') ?? "#{$id}") : '';
        $yesNo = fn ($v) => $v === null || $v === '' ? '' : ((int) $v === 1 ? 'Yes' : 'No');
        $date = fn ($v, string $fmt) => $v ? \Carbon\Carbon::parse($v)->format($fmt) : '';

        $out = [];
        foreach (array_keys(self::LABELS) as $k) {
            $v = $c->getAttribute($k);
            $out[$k] = match ($k) {
                'gender'          => $v === null || $v === '' ? '' : ((int) $v === 1 ? 'Male' : 'Female'),
                'civil_status'    => $lookup('eb_civil', $v),
                'approval_status' => $lookup('eb_approval_status', $v),
                'address'         => $lookup('eb_address', $v),
                'owner_status'    => $v === null || $v === '' ? '' : ((int) $v === 1 ? 'Owner' : 'Renter / Others'),
                'is_active'       => $v === null || $v === '' ? '' : ((int) $v === 1 ? 'Active' : 'Inactive'),
                'is_pwd', 'is_soloparents', 'voters', 'is_verify' => $yesNo($v),
                'stay_since_birth' => $v ? 'Yes' : 'No',
                'bday'            => $date($v, 'M d, Y'),
                'year_stay'       => $date($v, 'F Y'),
                default           => trim((string) ($v ?? '')),
            };
        }
        // Fields the barangay added (Settings → Citizen Fields).
        $vals = $c->custom_fields ?? [];
        foreach (CitizenCustomFields::all() as $f) {
            $out['custom.' . $f->key] = CitizenCustomFields::display($f, $vals[$f->key] ?? null);
        }
        return $out;
    }

    /**
     * Fields that differ between two snapshots: key => ['from' => …, 'to' => …] ("—" for empty).
     * $photoChanged adds the photo even when the file name stayed the same.
     */
    public static function diff(array $before, array $after, bool $photoChanged = false): array
    {
        $changed = [];
        foreach ($after as $k => $to) {
            $from = $before[$k] ?? '';
            if ($k === 'profile') {
                if ($photoChanged || $from !== $to) $changed[$k] = ['from' => $from ? 'Old photo' : '—', 'to' => 'New photo'];
                continue;
            }
            if ($from !== $to) $changed[$k] = ['from' => $from === '' ? '—' : $from, 'to' => $to === '' ? '—' : $to];
        }
        return $changed;
    }
}
