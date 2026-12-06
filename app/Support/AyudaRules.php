<?php

namespace App\Support;

use App\Models\Address;
use App\Models\Ayuda;
use App\Models\Citizen;
use App\Models\Tag;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Who qualifies for an ayuda.
 *
 * Rules (stored as JSON on eb_ayuda.rules):
 *   categories  senior | pwd | solo_parent | voter     \  "who qualifies": match ANY of them,
 *   tags        tag ids                                  /  or ALL of them (match = any | all)
 *   zones       eb_address ids  (none = every zone)     — narrows the list
 *   age_min, age_max, sex (1 = male, 2 = female)       — narrow the list
 *
 * Per family / per household: the family or household qualifies when ANY member
 * qualifies, and the zone rule uses the household's zone. People not in a
 * family / household cannot be listed per family / household.
 */
class AyudaRules
{
    const CATEGORIES = [
        'senior'      => 'Senior citizen (60+)',
        'pwd'         => 'PWD',
        'solo_parent' => 'Solo parent',
        'voter'       => 'Registered voter',
    ];

    const SHORT = ['senior' => 'Senior', 'pwd' => 'PWD', 'solo_parent' => 'Solo parent', 'voter' => 'Voter'];

    /** Clean the rules from the form. */
    public static function normalize(array $in): array
    {
        $ints = fn ($v) => array_values(array_unique(array_filter(array_map('intval', (array) $v))));
        $num  = fn ($v) => ($v === null || $v === '') ? null : max(0, min(130, (int) $v));
        return [
            'match'      => ($in['match'] ?? 'any') === 'all' ? 'all' : 'any',
            'categories' => array_values(array_intersect(array_keys(self::CATEGORIES), (array) ($in['categories'] ?? []))),
            'tags'       => $ints($in['tags'] ?? []),
            'zones'      => $ints($in['zones'] ?? []),
            'age_min'    => $num($in['age_min'] ?? null),
            'age_max'    => $num($in['age_max'] ?? null),
            'sex'        => in_array((string) ($in['sex'] ?? ''), ['1', '2'], true) ? (int) $in['sex'] : null,
        ];
    }

    /** Plain-words lines for the rules. */
    public static function describe(array $rules): array
    {
        $r = self::normalize($rules);
        $who = collect($r['categories'])->map(fn ($c) => self::CATEGORIES[$c])
            ->merge($r['tags'] ? Tag::whereIn('id', $r['tags'])->orderBy('name')->pluck('name')->map(fn ($t) => "tag “{$t}”") : [])
            ->values();
        $lines = [];
        $lines[] = $who->isEmpty() ? 'All residents' : $who->implode($r['match'] === 'all' ? ' and ' : ' or ');
        if ($r['zones']) {
            $lines[] = 'In ' . Address::withoutGlobalScope(ZoneAccess::SCOPE)->whereIn('id', $r['zones'])->orderBy('description')->pluck('description')->implode(', ');
        }
        if ($r['age_min'] !== null || $r['age_max'] !== null) {
            $lines[] = match (true) {
                $r['age_min'] !== null && $r['age_max'] !== null => "Age {$r['age_min']}–{$r['age_max']}",
                $r['age_min'] !== null => "Age {$r['age_min']} and up",
                default => "Age {$r['age_max']} and below",
            };
        }
        if ($r['sex']) $lines[] = $r['sex'] === 1 ? 'Male only' : 'Female only';
        return $lines;
    }

    /**
     * Residents who meet the person rules (categories, tags, age, sex).
     * The zone rule is NOT applied here (for families / households it uses the household's zone).
     */
    public static function people(array $rules): Collection
    {
        $r = self::normalize($rules);
        $today = today();

        $q = Citizen::withoutGlobalScope(ZoneAccess::SCOPE)
            ->select(['id', 'fname', 'mname', 'lname', 'suffix', 'bday', 'gender', 'address', 'familyId', 'isHead', 'is_pwd', 'is_soloparents', 'voters'])
            ->with('tags:eb_tags.id,eb_tags.name')
            ->when($r['age_min'] !== null, fn ($q) => $q->whereDate('bday', '<=', $today->copy()->subYears($r['age_min'])))
            ->when($r['age_max'] !== null, fn ($q) => $q->whereDate('bday', '>', $today->copy()->subYears($r['age_max'] + 1)))
            ->when($r['sex'], fn ($q, $s) => $q->where('gender', $s));

        $conds = [];
        foreach ($r['categories'] as $c) {
            $conds[] = match ($c) {
                'senior'      => fn ($w) => $w->whereDate('bday', '<=', $today->copy()->subYears(60)),
                'pwd'         => fn ($w) => $w->where('is_pwd', 1),
                'solo_parent' => fn ($w) => $w->where('is_soloparents', 1),
                'voter'       => fn ($w) => $w->where('voters', 1),
            };
        }
        if ($r['tags']) {
            if ($r['match'] === 'all') {
                foreach ($r['tags'] as $t) $conds[] = fn ($w) => $w->whereHas('tags', fn ($x) => $x->where('eb_tags.id', $t));
            } else {
                $conds[] = fn ($w) => $w->whereHas('tags', fn ($x) => $x->whereIn('eb_tags.id', $r['tags']));
            }
        }
        if ($conds) {
            if ($r['match'] === 'all') {
                foreach ($conds as $c) $q->where($c);
            } else {
                $q->where(function ($w) use ($conds) {
                    foreach ($conds as $c) $w->orWhere(fn ($x) => $c($x));
                });
            }
        }

        return $q->get();
    }

    /** Why this person qualifies, using only the categories / tags in the rules: "Senior, PWD". */
    public static function reasons(Citizen $c, array $rules): string
    {
        $r = self::normalize($rules);
        $age = $c->bday ? $c->bday->age : null;
        $have = [
            'senior'      => $age !== null && $age >= 60,
            'pwd'         => (int) $c->is_pwd === 1,
            'solo_parent' => (int) $c->is_soloparents === 1,
            'voter'       => (int) $c->voters === 1,
        ];
        return collect($r['categories'])->filter(fn ($k) => $have[$k])->map(fn ($k) => self::SHORT[$k])
            ->merge($c->tags->whereIn('id', $r['tags'])->pluck('name'))
            ->implode(', ');
    }

    /**
     * The units that qualify, keyed by unit_key:
     *   ['c:12' => ['citizen_id' => 12, 'family_id' => null, 'household_id' => null, 'zone_id' => 3, 'qualified_by' => 'Senior, PWD'], …]
     * citizen_id is the receiver (the person, or the family / household head).
     */
    public static function units(string $unit, array $rules): Collection
    {
        $r = self::normalize($rules);
        $people = self::people($r);
        $zoneOk = fn ($z) => !$r['zones'] || in_array((int) $z, $r['zones'], true);
        $why = fn ($c) => self::reasons($c, $r);

        if ($unit === 'citizen') {
            return $people->filter(fn ($c) => $zoneOk($c->address))
                ->mapWithKeys(fn ($c) => ['c:' . $c->id => [
                    'citizen_id' => $c->id, 'family_id' => null, 'household_id' => null,
                    'zone_id' => $c->address ? (int) $c->address : null, 'qualified_by' => $why($c) ?: null,
                ]]);
        }

        // Families of the qualifying people (with their household and head).
        $byFamily = $people->whereNotNull('familyId')->groupBy('familyId');
        if ($byFamily->isEmpty()) return collect();
        $families = DB::table('eb_family as f')
            ->leftJoin('eb_household as h', 'h.id', '=', 'f.householdId')
            ->whereIn('f.id', $byFamily->keys())
            ->get(['f.id', 'f.citizenId as head_id', 'f.householdId as household_id', 'h.addressId as hh_zone', 'h.citizenHeadId as hh_head', 'h.is_active as hh_active'])
            ->keyBy('id');
        // Heads must still be active residents to receive.
        $headIds = $families->pluck('head_id')->merge($families->pluck('hh_head'))->filter()->unique();
        $heads = Citizen::withoutGlobalScope(ZoneAccess::SCOPE)->whereIn('id', $headIds)->get(['id', 'address'])->keyBy('id');

        $explain = function (Collection $members) use ($why) {
            $parts = $members->map(fn ($c) => trim($c->fname . ' ' . $c->lname) . (($w = $why($c)) ? " ({$w})" : ''))->values();
            return $parts->take(3)->implode('; ') . ($parts->count() > 3 ? '; and ' . ($parts->count() - 3) . ' more' : '');
        };

        $out = collect();
        if ($unit === 'family') {
            foreach ($byFamily as $fid => $members) {
                $f = $families[$fid] ?? null;
                if (!$f) continue;
                $receiver = $heads->has($f->head_id) ? (int) $f->head_id : (int) $members->first()->id;
                $zone = $f->hh_zone ?: ($heads[$f->head_id]->address ?? $members->first()->address);
                if (!$zoneOk($zone)) continue;
                $out['f:' . $fid] = ['citizen_id' => $receiver, 'family_id' => (int) $fid, 'household_id' => null,
                    'zone_id' => $zone ? (int) $zone : null, 'qualified_by' => $explain($members)];
            }
            return $out;
        }

        // Per household: group the families' members by household (active households only).
        $byHousehold = [];
        foreach ($byFamily as $fid => $members) {
            $f = $families[$fid] ?? null;
            if (!$f || !$f->household_id || !$f->hh_active) continue;
            $byHousehold[$f->household_id] ??= ['f' => $f, 'members' => collect()];
            $byHousehold[$f->household_id]['members'] = $byHousehold[$f->household_id]['members']->merge($members);
        }
        foreach ($byHousehold as $hid => ['f' => $f, 'members' => $members]) {
            if (!$zoneOk($f->hh_zone)) continue;
            $receiver = $heads->has($f->hh_head) ? (int) $f->hh_head : (int) $members->first()->id;
            $out['h:' . $hid] = ['citizen_id' => $receiver, 'family_id' => null, 'household_id' => (int) $hid,
                'zone_id' => $f->hh_zone ? (int) $f->hh_zone : null, 'qualified_by' => $explain($members)];
        }
        return $out;
    }

    /**
     * The unit a citizen belongs to for this ayuda (used when scanning an ID or adding by hand):
     * ['key' => 'h:3', 'citizen_id' => head, 'family_id' => …, 'household_id' => …, 'zone_id' => …]
     * or null when they are not in a family / household (per family / per household ayuda).
     */
    public static function unitOf(Ayuda $ayuda, Citizen $c): ?array
    {
        if ($ayuda->unit === 'citizen') {
            return ['key' => 'c:' . $c->id, 'citizen_id' => $c->id, 'family_id' => null, 'household_id' => null, 'zone_id' => $c->address ? (int) $c->address : null];
        }
        if (!$c->familyId) return null;
        $f = DB::table('eb_family as f')->leftJoin('eb_household as h', 'h.id', '=', 'f.householdId')
            ->where('f.id', $c->familyId)
            ->first(['f.id', 'f.citizenId as head_id', 'f.householdId as household_id', 'h.addressId as hh_zone', 'h.citizenHeadId as hh_head']);
        if (!$f) return null;
        if ($ayuda->unit === 'family') {
            return ['key' => 'f:' . $f->id, 'citizen_id' => (int) ($f->head_id ?: $c->id), 'family_id' => (int) $f->id, 'household_id' => null,
                'zone_id' => (int) ($f->hh_zone ?: $c->address) ?: null];
        }
        if (!$f->household_id) return null;
        return ['key' => 'h:' . $f->household_id, 'citizen_id' => (int) ($f->hh_head ?: $c->id), 'family_id' => null, 'household_id' => (int) $f->household_id,
            'zone_id' => $f->hh_zone ? (int) $f->hh_zone : null];
    }

    /** Count per zone for a set of units: [zone_id => n]. */
    public static function perZone(Collection $units): Collection
    {
        return $units->groupBy(fn ($u) => (int) $u['zone_id'])->map->count();
    }
}
