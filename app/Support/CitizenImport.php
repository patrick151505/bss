<?php

namespace App\Support;

use App\Models\Address;
use App\Models\CivilStatus;
use Illuminate\Support\Facades\Validator;

/**
 * Citizens → Import CSV: reads a spreadsheet saved as CSV and checks every row
 * with the same rules as the Add Citizen form (Settings → Citizen Fields,
 * zone address rules, duplicate check). Household details are not imported —
 * people are put in households afterwards from the Households page.
 *
 * The header row is matched loosely (capitals, spaces, "*" and symbols are
 * ignored, and common other names are accepted), so a file from Citizens →
 * Export can be imported too.
 */
class CitizenImport
{
    public const MAX_ROWS = 3000;

    /** The example row in the template is skipped when its note starts with this. */
    public const SAMPLE_MARK = 'SAMPLE ROW';

    /**
     * field => [header, other accepted headers, what to type].
     * The order is the template's column order.
     */
    public const COLUMNS = [
        'lname'            => ['Last Name',   ['surname', 'apelyido', 'family name'], ''],
        'fname'            => ['First Name',  ['given name', 'pangalan'], ''],
        'mname'            => ['Middle Name', ['middle', 'mi'], ''],
        'suffix'           => ['Suffix',      ['ext', 'extension', 'name extension'], 'Jr., Sr., III'],
        'gender'           => ['Gender',      ['sex', 'kasarian'], 'Male or Female (M / F also work)'],
        'bday'             => ['Birthday',    ['birthdate', 'date of birth', 'birth date', 'dob', 'kaarawan'], 'YYYY-MM-DD, e.g. 1990-05-14 (05/14/1990 also works)'],
        'bplace'           => ['Place of Birth', ['birthplace', 'birth place', 'pob'], ''],
        'civil_status'     => ['Civil Status', ['status', 'civil'], ''],
        'citizenship'      => ['Citizenship', ['nationality'], 'e.g. Filipino'],
        'occupation'       => ['Occupation',  ['job', 'work', 'trabaho'], ''],
        'address'          => ['Zone / Area', ['zone', 'purok', 'area', 'sitio', 'zone area'], 'The zone name exactly as in Settings → Addresses'],
        'no'               => ['House No',    ['house number', 'no', 'house no'], ''],
        'street'           => ['Street',      ['street name'], ''],
        'blk'              => ['Block',       ['blk'], 'Number only'],
        'lot'              => ['Lot',         ['lot no'], 'Number only'],
        'phase'            => ['Phase',       ['phase no'], 'Number only'],
        'year_stay'        => ['Year of Stay', ['resident since', 'year of residency', 'residing since'], 'Year they started living here, e.g. 2015 (or 2015-06)'],
        'owner_status'     => ['Owner Status', ['house owner status', 'ownership'], 'Owner or Renter (blank = Owner)'],
        'house_owner_name' => ['House Owner', ['house owner name', 'owner name'], 'Only for renters: name of the house owner'],
        'contact'          => ['Contact No',  ['contact', 'contact number', 'mobile', 'mobile no', 'cellphone', 'phone', 'cp no'], '11 digits starting with 09'],
        'email'            => ['Email',       ['email address', 'e mail'], ''],
        'voters'           => ['Voter',       ['registered voter', 'is voter'], 'Yes or No (blank = No)'],
        'pricinct_no'      => ['Precinct No', ['precinct', 'precinct number'], 'Needed when Voter is Yes, e.g. 0055F'],
        'is_pwd'           => ['PWD',         ['is pwd', 'person with disability'], 'Yes or No (blank = No)'],
        'is_soloparents'   => ['Solo Parent', ['is solo parent', 'soloparent'], 'Yes or No (blank = No)'],
        'ic_fullname'      => ['Emergency Contact Name', ['ice full name', 'ice name', 'emergency name', 'in case of emergency'], ''],
        'ic_relationship'  => ['Emergency Contact Relationship', ['ice relationship', 'emergency relationship'], 'e.g. Spouse, Mother'],
        'ic_contact'       => ['Emergency Contact No', ['ice contact', 'emergency contact number', 'emergency contact'], '11 digits starting with 09'],
        'ic_address'       => ['Emergency Contact Address', ['ice address', 'emergency address'], ''],
        'ic_email'         => ['Emergency Contact Email', ['ice email', 'emergency email'], ''],
        'note'             => ['Notes',       ['note', 'remarks'], ''],
    ];

    /** Columns that must be in the file (the database needs them). */
    public const LOCKED = ['lname', 'fname', 'gender', 'bday', 'bplace', 'civil_status', 'address'];

    private array $zones;      // normalised name => Address
    private array $zonesById;  // id => Address
    private array $civil;      // normalised name => id

    public function __construct()
    {
        $active = Address::where('is_active', true)->get();
        $this->zonesById = $active->keyBy('id')->all();
        $this->zones = $active->mapWithKeys(fn ($a) => [self::key($a->description) => $a])->all();
        $this->civil = CivilStatus::all()->mapWithKeys(fn ($c) => [self::key($c->description) => $c->id])->all();
        $this->civil += ['widow' => $this->civil['widowed'] ?? null, 'livein' => $this->civil['livein'] ?? null, 'separate' => $this->civil['separated'] ?? null];
        $this->civil = array_filter($this->civil);
    }

    /** Is this column required right now (locked, or turned on in Settings → Citizen Fields)? */
    public static function required(string $field): bool
    {
        return in_array($field, self::LOCKED, true)
            || (isset(CitizenFieldRules::FIELDS[$field]) && CitizenFieldRules::required($field));
    }

    /** "Zone / Area *" → "zonearea" — for matching headers and names. */
    public static function key(?string $s): string
    {
        $s = mb_strtolower(strtr(trim((string) $s), ['ñ' => 'n', 'Ñ' => 'n']));
        return preg_replace('/[^a-z0-9]/', '', $s);
    }

    // ── Template ────────────────────────────────────────────────────

    /** Header row + one example row for the downloadable template. */
    public function template(): array
    {
        $header = [];
        foreach (self::COLUMNS as $field => [$label]) {
            $header[] = $label . (self::required($field) ? ' *' : '');
        }

        // An example zone that needs no block/lot, so the sample row is valid.
        $zone = collect($this->zonesById)->first(fn ($a) => trim((string) $a->rules_required) === '')
            ?? collect($this->zonesById)->first();
        $needs = $zone ? array_filter(array_map('trim', explode(',', (string) $zone->rules_required))) : [];

        $sample = [
            'lname' => 'Dela Cruz', 'fname' => 'Juan', 'mname' => 'Santos', 'suffix' => '',
            'gender' => 'Male', 'bday' => '1990-05-14', 'bplace' => 'Tagaytay City',
            'civil_status' => 'Married', 'citizenship' => 'Filipino', 'occupation' => 'Driver',
            'address' => $zone?->description ?? '', 'no' => '12', 'street' => 'Rizal St.',
            'blk' => in_array('blk', $needs) ? '1' : '', 'lot' => in_array('lot', $needs) ? '1' : '',
            'phase' => in_array('phase', $needs) ? '1' : '',
            'year_stay' => '2015', 'owner_status' => 'Owner', 'house_owner_name' => '',
            'contact' => '09171234567', 'email' => '', 'voters' => 'Yes', 'pricinct_no' => '0123A',
            'is_pwd' => 'No', 'is_soloparents' => 'No',
            'ic_fullname' => 'Maria Dela Cruz', 'ic_relationship' => 'Spouse', 'ic_contact' => '09181234567',
            'ic_address' => 'Same address', 'ic_email' => '',
            'note' => self::SAMPLE_MARK . ' - delete this row before importing',
        ];

        return [$header, array_map(fn ($f) => $sample[$f] ?? '', array_keys(self::COLUMNS))];
    }

    // ── Reading the file ────────────────────────────────────────────

    /**
     * Read a CSV file into rows keyed by field.
     * @return array{error: ?string, rows: array<int, array>, ignored: string[], samples: int}
     *         rows are keyed by spreadsheet row number (header = row 1).
     */
    public function read(string $path): array
    {
        $out = ['error' => null, 'rows' => [], 'ignored' => [], 'samples' => 0];

        $raw = (string) @file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (!mb_check_encoding($raw, 'UTF-8')) {
            // Excel "CSV" on Windows saves in ANSI — keeps ñ readable.
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }
        $raw = str_replace(["\r\n", "\r"], "\n", $raw);
        if (trim($raw) === '') {
            $out['error'] = 'The file is empty.';
            return $out;
        }

        // Some Excel settings save with ";" instead of ",".
        $firstLine = strtok($raw, "\n");
        $delim = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $raw);
        rewind($fh);

        $headers = fgetcsv($fh, 0, $delim) ?: [];
        $lookup = [];
        foreach (self::COLUMNS as $field => [$label, $aliases]) {
            $lookup[self::key($label)] = $field;
            foreach ($aliases as $a) {
                $lookup[self::key($a)] ??= $field;
            }
        }

        $map = [];
        foreach ($headers as $i => $h) {
            $k = self::key($h);
            if ($k === '') {
                continue;
            }
            if (isset($lookup[$k]) && !in_array($lookup[$k], $map, true)) {
                $map[$i] = $lookup[$k];
            } else {
                $out['ignored'][] = trim($h);
            }
        }

        $missing = array_filter(self::LOCKED, fn ($f) => !in_array($f, $map, true));
        if ($missing) {
            fclose($fh);
            $out['error'] = 'These columns are missing from the first row: '
                . implode(', ', array_map(fn ($f) => self::COLUMNS[$f][0], $missing))
                . '. Download the template and keep its first row as it is.';
            return $out;
        }

        $line = 1;
        while (($cells = fgetcsv($fh, 0, $delim)) !== false) {
            $line++;
            $row = [];
            foreach ($map as $i => $field) {
                $row[$field] = trim(preg_replace('/\s+/u', ' ', (string) ($cells[$i] ?? '')));
            }
            if (implode('', $row) === '') {
                continue;                                   // blank line
            }
            if (str_starts_with(mb_strtoupper($row['note'] ?? ''), self::SAMPLE_MARK)) {
                $out['samples']++;
                continue;
            }
            $out['rows'][$line] = $row;
            if (count($out['rows']) > self::MAX_ROWS) {
                fclose($fh);
                $out['error'] = 'The file has more than ' . number_format(self::MAX_ROWS) . ' people. Split it into smaller files.';
                $out['rows'] = [];
                return $out;
            }
        }
        fclose($fh);

        if (!$out['rows']) {
            $out['error'] = 'No people found under the first row.';
        }
        return $out;
    }

    // ── Checking ────────────────────────────────────────────────────

    /**
     * Check every row.
     * @return array<int, array{row:int, data:array, name:string, errors:string[], similar:?string}>
     */
    public function check(array $rows): array
    {
        $results = [];
        $seen = [];          // same person twice in the file
        $seenUnique = [];    // unique fields (Settings) twice in the file

        foreach ($rows as $line => $row) {
            [$data, $errors] = $this->normalise($row);
            $name = trim(($row['lname'] ?? '') . ', ' . ($row['fname'] ?? '') . ' ' . ($row['mname'] ?? ''), ' ,');

            $v = Validator::make($data, $this->rules($data), $this->messages(), $this->attributes());
            foreach ($v->errors()->messages() as $field => $msgs) {
                if (!isset($errors[$field])) {          // a wrong value already said what's wrong
                    $errors[$field] = $msgs[0];
                }
            }
            $errors = array_values($errors);

            $similar = null;
            if (!$errors) {
                $key = CitizenDuplicates::norm($data['fname']) . '|' . CitizenDuplicates::norm($data['lname']) . '|' . $data['bday'];
                if (isset($seen[$key])) {
                    $errors[] = "Same person as row {$seen[$key]} of this file.";
                } else {
                    $seen[$key] = $line;
                }

                foreach (['contact', 'email'] as $f) {
                    if (CitizenFieldRules::unique($f) && ($data[$f] ?? '') !== '') {
                        $k = $f . '|' . mb_strtolower($data[$f]);
                        if (isset($seenUnique[$k])) {
                            $errors[] = CitizenFieldRules::FIELDS[$f][0] . " is the same as row {$seenUnique[$k]} of this file.";
                        } else {
                            $seenUnique[$k] = $line;
                        }
                    }
                }

                if (!$errors) {
                    $dup = CitizenDuplicates::check($data['fname'], $data['lname'], $data['bday'], null, $data['mname']);
                    if ($dup['block']) {
                        $errors[] = $dup['block'];
                    } elseif ($dup['similar']->isNotEmpty()) {
                        $d = CitizenDuplicates::describe($dup['similar']->first());
                        $similar = "{$d['reason']}: {$d['name']} ({$d['code']}), born {$d['bday']}";
                    }
                }
            }

            $results[] = ['row' => $line, 'data' => $data, 'name' => $name, 'errors' => array_values(array_unique($errors)), 'similar' => $similar];
        }

        return $results;
    }

    /** Turn the typed text into what the database stores. Returns [data, errors]. */
    private function normalise(array $r): array
    {
        $errors = [];
        $get = fn ($f) => ($r[$f] ?? '') === '' ? null : $r[$f];

        $d = [];
        foreach (['fname', 'lname', 'mname', 'suffix', 'bplace', 'citizenship', 'occupation', 'no', 'street',
                  'email', 'ic_fullname', 'ic_relationship', 'ic_address', 'ic_email', 'note', 'house_owner_name'] as $f) {
            $d[$f] = $get($f);
        }
        foreach (['blk', 'lot', 'phase'] as $f) {
            $d[$f] = $get($f);
        }

        // Gender: 1 = male, 0 = female.
        $g = self::key($get('gender'));
        $d['gender'] = match (true) {
            in_array($g, ['m', 'male', 'lalaki', 'l'], true)   => 1,
            in_array($g, ['f', 'female', 'babae', 'b'], true)  => 0,
            default => null,
        };
        if ($get('gender') !== null && $d['gender'] === null) {
            $errors['gender'] = 'Gender "' . $get('gender') . '" — type Male or Female.';
        }

        // Birthday.
        $d['bday'] = null;
        if ($get('bday') !== null) {
            $d['bday'] = self::date($get('bday'));
            if (!$d['bday']) {
                $errors['bday'] = 'Birthday "' . $get('bday') . '" is not a date — use YYYY-MM-DD, e.g. 1990-05-14.';
            }
        }

        // Civil status by name (or its number).
        $d['civil_status'] = null;
        if ($get('civil_status') !== null) {
            $cs = $get('civil_status');
            $d['civil_status'] = ctype_digit($cs) ? (int) $cs : ($this->civil[self::key($cs)] ?? null);
            if (!$d['civil_status']) {
                $errors['civil_status'] = 'Civil Status "' . $cs . '" is not on the list (' . implode(', ', CivilStatus::orderBy('id')->pluck('description')->all()) . ').';
            }
        }

        // Zone by name (or its number).
        $d['address'] = null;
        if ($get('address') !== null) {
            $z = $get('address');
            $zone = ctype_digit($z) ? ($this->zonesById[(int) $z] ?? null) : ($this->zones[self::key($z)] ?? null);
            if ($zone) {
                $d['address'] = $zone->id;
            } else {
                $errors['address'] = 'Zone "' . $z . '" is not one of the active zones in Settings → Addresses.';
            }
        }

        // Year of stay → first day of that month.
        $d['year_stay'] = null;
        if (($ys = $get('year_stay')) !== null) {
            if (preg_match('/^(\d{4})$/', $ys, $m)) {
                $d['year_stay'] = "{$m[1]}-01-01";
            } elseif (preg_match('/^(\d{4})[-\/](\d{1,2})$/', $ys, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12) {
                $d['year_stay'] = sprintf('%s-%02d-01', $m[1], $m[2]);
            } elseif ($date = self::date($ys)) {
                $d['year_stay'] = substr($date, 0, 7) . '-01';
            } else {
                $errors['year_stay'] = 'Year of Stay "' . $ys . '" — type a year, e.g. 2015.';
            }
            if ($d['year_stay'] && $d['year_stay'] > now()->toDateString()) {
                $errors['year_stay'] = 'Year of Stay cannot be in the future.';
            }
        }

        // Owner (1) or renter / others (0). Blank = owner.
        $o = self::key($get('owner_status'));
        $d['owner_status'] = match (true) {
            $o === '' || in_array($o, ['owner', 'own', 'yes', 'y', '1', 'mayari'], true) => 1,
            in_array($o, ['renter', 'rent', 'renting', 'others', 'other', 'rentersothers', 'no', 'n', '0', 'umuupa', 'caretaker', 'sharer'], true) => 0,
            default => null,
        };
        if ($d['owner_status'] === null) {
            $errors['owner_status'] = 'Owner Status "' . $get('owner_status') . '" — type Owner or Renter.';
            $d['owner_status'] = 1;
        }
        if ($d['owner_status'] === 1) {
            $d['house_owner_name'] = null;
        }

        // Yes / No flags.
        foreach (['voters' => 'Voter', 'is_pwd' => 'PWD', 'is_soloparents' => 'Solo Parent'] as $f => $label) {
            $val = self::key($get($f));
            $d[$f] = match (true) {
                $val === '' || in_array($val, ['no', 'n', '0', 'false', 'hindi'], true) => 0,
                in_array($val, ['yes', 'y', '1', 'true', 'oo', 'registered'], true)    => 1,
                default => null,
            };
            if ($d[$f] === null) {
                $errors[$f] = "{$label} \"{$get($f)}\" — type Yes or No.";
                $d[$f] = 0;
            }
        }
        $d['pricinct_no'] = $d['voters'] ? $get('pricinct_no') : null;

        // Phone numbers: Excel drops the leading 0 (9171234567 → 09171234567).
        foreach (['contact', 'ic_contact'] as $f) {
            $p = $get($f);
            if ($p !== null) {
                $p = preg_replace('/[^\d+]/', '', $p);
                if (str_starts_with($p, '+63')) {
                    $p = '0' . substr($p, 3);
                } elseif (str_starts_with($p, '63') && strlen($p) === 12) {
                    $p = '0' . substr($p, 2);
                } elseif (strlen($p) === 10 && str_starts_with($p, '9')) {
                    $p = '0' . $p;
                }
            }
            $d[$f] = $p;
        }

        return [$d, $errors];
    }

    /** The Add Citizen form's rules, for one row. */
    private function rules(array $d): array
    {
        $phone = fn (string $label) => function ($attr, $value, $fail) use ($label) {
            if ($value && (!ctype_digit($value) || !str_starts_with($value, '09') || strlen($value) !== 11)) {
                $fail("{$label} must be 11 digits starting with 09.");
            }
        };

        $rules = [
            'fname'            => 'required|max:250',
            'lname'            => 'required|max:250',
            'mname'            => 'nullable|max:250',
            'suffix'           => 'nullable|max:50',
            'gender'           => 'required|in:0,1',
            'civil_status'     => 'required|exists:eb_civil,id',
            'bday'             => 'required|date|before:today',
            'bplace'           => 'required|max:250',
            'citizenship'      => 'required|max:250',
            'occupation'       => 'nullable|max:250',
            'address'          => ['required', ZoneAccess::rule()],
            'year_stay'        => 'required|date',
            'owner_status'     => 'required|in:0,1',
            'house_owner_name' => 'nullable|string|max:150',
            'email'            => 'nullable|email|max:250',
            'ic_fullname'      => 'nullable|max:250',
            'ic_relationship'  => 'nullable|max:250',
            'ic_address'       => 'nullable|max:500',
            'ic_contact'       => ['nullable', $phone('Emergency Contact No')],
            'ic_email'         => 'nullable|email|max:250',
            'contact'          => ['nullable', $phone('Contact No')],
            'note'             => 'nullable|max:1000',
            'no'               => 'nullable|max:50',
            'street'           => 'nullable|max:250',
            'blk'              => 'nullable|numeric|min:1|max:9999',
            'lot'              => 'nullable|numeric|min:1|max:9999',
            'phase'            => 'nullable|numeric|min:1|max:99',
        ];
        if ($d['voters']) {
            $rules['pricinct_no'] = 'required|min:5|max:6';
        }

        // The zone's own required address parts (e.g. block and lot in a subdivision).
        $zone = $this->zonesById[$d['address'] ?? 0] ?? null;
        foreach (array_filter(array_map('trim', explode(',', (string) $zone?->rules_required))) as $field) {
            $rules[$field] = match ($field) {
                'street' => 'required|max:250',
                'phase'  => 'required|numeric|min:1|max:99',
                default  => 'required|numeric|min:1|max:9999',
            };
        }

        $rules = CitizenFieldRules::apply($rules);
        unset($rules['profile']);              // photos are added later, one by one
        return $rules;
    }

    private function messages(): array
    {
        return [
            'pricinct_no.required' => 'Precinct No is needed when Voter is Yes.',
            'pricinct_no.min'      => 'Precinct No must be at least 5 characters (e.g. 0055F).',
            'pricinct_no.max'      => 'Precinct No must not be more than 6 characters.',
            'bday.before'          => 'Birthday must be a past date.',
            'required'             => ':attribute is empty.',
            'blk.required'         => 'Block is needed for this zone.',
            'lot.required'         => 'Lot is needed for this zone.',
            'phase.required'       => 'Phase is needed for this zone.',
            'street.required'      => 'Street is needed for this zone.',
            'numeric'              => ':attribute must be a number.',
        ];
    }

    private function attributes(): array
    {
        $labels = array_map(fn ($c) => $c[0], self::COLUMNS);
        return $labels;
    }

    /** Accept the date styles people (and Excel) type. Returns Y-m-d or null. */
    public static function date(string $s): ?string
    {
        $s = trim($s);
        foreach (['Y-m-d', 'Y/m/d', 'm/d/Y', 'n/j/Y', 'm-d-Y', 'm/d/y', 'n/j/y', 'F j, Y', 'F d, Y', 'M j, Y', 'M d, Y', 'j F Y', 'd-M-Y', 'd-M-y', 'j-M-y'] as $fmt) {
            $d   = \DateTime::createFromFormat('!' . $fmt, $s);
            $err = \DateTime::getLastErrors();
            // Rejects impossible dates such as 02/30/1990 (PHP would roll them over).
            if (!$d || ($err && ($err['warning_count'] || $err['error_count']))) {
                continue;
            }
            $year = (int) $d->format('Y');
            if ($year < 1900 || $year > (int) now()->year) {
                return null;
            }
            return $d->format('Y-m-d');
        }
        return null;
    }
}
