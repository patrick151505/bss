<?php

namespace App\Support;

use App\Models\Address;
use App\Models\BdrrmEvacuee;
use App\Models\BdrrmIncident;
use App\Models\Citizen;
use App\Models\Family;
use App\Models\Household;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * BDRRM helpers: the household card shown at check-in, the "who needs priority"
 * flags, and the incident dashboard numbers (people inside, per center,
 * vulnerable groups, households fully accounted for).
 */
class Evacuation
{
    /** Priority flags for one person: Senior, PWD, Solo parent, Under 5, Pregnant, Lactating. */
    public static function flags(?int $age, bool $pwd = false, bool $solo = false, bool $pregnant = false, bool $lactating = false): array
    {
        return array_values(array_filter([
            $age !== null && $age >= 60 ? 'Senior' : null,
            $pwd ? 'PWD' : null,
            $solo ? 'Solo parent' : null,
            $age !== null && $age < 5 ? ($age < 1 ? 'Infant' : 'Under 5') : null,
            $pregnant ? 'Pregnant' : null,
            $lactating ? 'Lactating' : null,
        ]));
    }

    /**
     * Everyone who belongs with this citizen: the whole household (grouped by family),
     * or the family, or just the person. Each member carries where they are now.
     */
    public static function unitFor(BdrrmIncident $incident, Citizen $citizen): array
    {
        $family = $citizen->familyId ? Family::find($citizen->familyId) : null;
        $household = $family?->householdId
            ? Household::withoutGlobalScope(ZoneAccess::SCOPE)->where('is_active', 1)->with('address')->find($family->householdId)
            : null;

        $families = $household
            ? Family::where('householdId', $household->id)->get()
            : collect($family ? [$family] : []);

        $members = $families->isNotEmpty()
            ? Citizen::withoutGlobalScope(ZoneAccess::SCOPE)->with('addressZone')->whereIn('familyId', $families->pluck('id'))->get()
            : collect();
        if (! $members->contains('id', $citizen->id)) {
            $members->push($citizen->loadMissing('addressZone'));
        }

        $records = BdrrmEvacuee::withoutGlobalScope(ZoneAccess::SCOPE)->with('center')
            ->where('incident_id', $incident->id)->whereIn('citizen_id', $members->pluck('id'))->get()->keyBy('citizen_id');

        $zoneId = $household?->addressId ?: ($citizen->address ?: null);
        $member = function (Citizen $c) use ($records, $citizen, $families) {
            $r = $records[$c->id] ?? null;
            $isHead = (bool) $families->firstWhere('citizenId', $c->id);
            return [
                'id'       => $c->id,
                'name'     => $c->full_name,
                'age'      => $c->age,
                'sex'      => in_array((int) $c->gender, [1, 2], true) ? (int) $c->gender : null,
                'photo'    => $c->profile_url,
                'is_head'  => $isHead,
                'scanned'  => $c->id === $citizen->id,
                'flags'    => self::flags($c->age, (int) $c->is_pwd === 1, (int) $c->is_soloparents === 1, (bool) $r?->is_pregnant, (bool) $r?->is_lactating),
                'record'   => $r ? [
                    'status'     => $r->status,
                    'label'      => $r->statusLabel(),
                    'tone'       => $r->statusTone(),
                    'center_id'  => $r->center_id,
                    'center'     => $r->center?->name,
                    'pregnant'   => (bool) $r->is_pregnant,
                    'lactating'  => (bool) $r->is_lactating,
                    'since'      => ($r->status === 'inside' ? $r->checked_in_at : $r->updated_at)?->format('M d, Y g:i A'),
                ] : null,
            ];
        };
        $sortMembers = fn (Collection $list) => $list
            ->sortBy(fn ($c) => [$families->firstWhere('citizenId', $c->id) ? 0 : 1, -($c->age ?? 0)])->values();

        $groups = $families->isNotEmpty()
            ? $families->sortBy(fn ($f) => $household && $f->citizenId === $household->citizenHeadId ? 0 : 1)->values()->map(function ($f) use ($members, $member, $sortMembers) {
                $list = $sortMembers($members->where('familyId', $f->id));
                $head = $list->firstWhere('id', $f->citizenId);
                return [
                    'id'      => $f->id,
                    'code'    => $f->formatted_id,
                    'title'   => ($head ? $head->lname : 'Family') . ' family',
                    'members' => $list->map($member)->values(),
                ];
            })->filter(fn ($g) => $g['members']->isNotEmpty())->values()
            : collect([['id' => null, 'code' => null, 'title' => 'No family record', 'members' => collect([$member($citizen)])]]);

        $all = $groups->flatMap(fn ($g) => $g['members']);
        $headName = $household ? Citizen::withoutGlobalScope(ZoneAccess::SCOPE)->find($household->citizenHeadId)?->lname : null;

        return [
            'anchor'       => $citizen->id,
            'household_id' => $household?->id,
            'code'         => $household?->formatted_id ?? ($family?->formatted_id),
            'title'        => $household ? (($headName ?: 'Unnamed') . ' household') : ($family ? $groups->first()['title'] : 'Person only (no household)'),
            'address'      => $household?->full_address ?: $citizen->addressZone?->description,
            'zone_id'      => $zoneId ? (int) $zoneId : null,
            'families'     => $groups,
            'counts'       => self::countMembers($all),
        ];
    }

    /** "3 of 5 inside, 4 of 5 accounted for". */
    public static function countMembers(Collection $members): array
    {
        $total = $members->count();
        $inside = $members->filter(fn ($m) => ($m['record']['status'] ?? null) === 'inside')->count();
        $accounted = $members->filter(fn ($m) => $m['record'] && (BdrrmEvacuee::STATUSES[$m['record']['status']][2] ?? false))->count();
        return ['total' => $total, 'inside' => $inside, 'accounted' => $accounted, 'complete' => $total > 0 && $accounted === $total];
    }

    /** Group key used for counting families: a family record, a lone resident, or a non-resident group. */
    public static function familyKey(BdrrmEvacuee $e): string
    {
        if ($e->citizen_id) {
            return $e->family_id ? 'f:' . $e->family_id : 'c:' . $e->citizen_id;
        }
        return $e->family_label ? 'n:' . mb_strtolower(trim($e->family_label)) : 'e:' . $e->id;
    }

    /** Group key used for counting households: the household record, otherwise the family / person / group. */
    public static function householdKey(BdrrmEvacuee $e): string
    {
        return $e->household_id ? 'h:' . $e->household_id : self::familyKey($e);
    }

    /** Groups counted in the reports, in this order. */
    const GROUPS = [
        'infant'    => 'Infants (under 1)',
        'toddler'   => 'Children 1 to 4',
        'child'     => 'Children 5 to 17',
        'adult'     => 'Adults 18 to 59',
        'senior'    => 'Senior citizens (60+)',
        'unknown'   => 'Age not recorded',
        'pwd'       => 'PWD',
        'solo'      => 'Solo parents',
        'pregnant'  => 'Pregnant',
        'lactating' => 'Lactating mothers',
    ];

    /** Which report groups one evacuee falls under (one age group, plus PWD / solo parent / pregnant / lactating). */
    public static function groupsOf(BdrrmEvacuee $e): array
    {
        $age = $e->displayAge();
        $c = $e->citizen;
        return array_values(array_filter([
            match (true) {
                $age === null => 'unknown',
                $age < 1      => 'infant',
                $age < 5      => 'toddler',
                $age < 18     => 'child',
                $age < 60     => 'adult',
                default       => 'senior',
            },
            (int) $c?->is_pwd === 1 ? 'pwd' : null,
            (int) $c?->is_soloparents === 1 ? 'solo' : null,
            $e->is_pregnant ? 'pregnant' : null,
            $e->is_lactating ? 'lactating' : null,
        ]));
    }

    /**
     * Counts for a set of evacuees: persons, families, households, male / female, and per group
     * the persons and the households with at least one such member.
     */
    public static function breakdown(Collection $evacuees): array
    {
        $groups = array_fill_keys(array_keys(self::GROUPS), ['persons' => 0, 'households' => []]);
        $sex = ['male' => 0, 'female' => 0];
        foreach ($evacuees as $e) {
            $hh = self::householdKey($e);
            foreach (self::groupsOf($e) as $g) {
                $groups[$g]['persons']++;
                $groups[$g]['households'][$hh] = true;
            }
            $s = $e->displaySex();
            if ($s === 1) $sex['male']++;
            if ($s === 2) $sex['female']++;
        }
        $groups = array_map(fn ($g) => ['persons' => $g['persons'], 'households' => count($g['households'])], $groups);
        $sum = fn (array $keys) => [
            'persons'    => $evacuees->filter(fn ($e) => array_intersect(self::groupsOf($e), $keys))->count(),
            'households' => $evacuees->filter(fn ($e) => array_intersect(self::groupsOf($e), $keys))->map(fn ($e) => self::householdKey($e))->unique()->count(),
        ];

        return [
            'persons'    => $evacuees->count(),
            'families'   => $evacuees->map(fn ($e) => self::familyKey($e))->unique()->count(),
            'households' => $evacuees->map(fn ($e) => self::householdKey($e))->unique()->count(),
            'groups'     => $groups,
            'children'   => $sum(['infant', 'toddler', 'child']),       // 0 to 17
            'priority'   => $sum(['infant', 'toddler', 'senior', 'pwd', 'solo', 'pregnant', 'lactating']),
        ] + $sex;
    }

    /** Everything on the incident dashboard. */
    public static function overview(BdrrmIncident $incident): array
    {
        $rows = BdrrmEvacuee::with('citizen:id,bday,gender,is_pwd,is_soloparents')
            ->where('incident_id', $incident->id)->get();
        $inside = $rows->where('status', 'inside');
        $served = $rows->whereNotNull('checked_in_at');
        $outside = $rows->where('status', 'relatives');
        $hh = fn (Collection $c) => $c->map(fn ($e) => self::householdKey($e))->unique()->count();
        $fam = fn (Collection $c) => $c->map(fn ($e) => self::familyKey($e))->unique()->count();

        $insideCounts = self::breakdown($inside);
        $stats = [
            'inside'            => $inside->count(),
            'inside_families'   => $insideCounts['families'],
            'inside_households' => $insideCounts['households'],
            'served'            => $served->count(),
            'served_families'   => $fam($served),
            'served_households' => $hh($served),
            'outside'           => $outside->count(),
            'outside_families'  => $fam($outside),
            'outside_households'=> $hh($outside),
            'missing'           => $rows->where('status', 'missing')->count(),
            'injured'           => $rows->where('status', 'injured')->count(),
            'deceased'          => $rows->where('status', 'deceased')->count(),
            'non_residents'     => $inside->whereNull('citizen_id')->count(),
            'male'              => $insideCounts['male'],
            'female'            => $insideCounts['female'],
        ];

        $perCenter = $incident->centers->map(function ($c) use ($served, $inside) {
            $here = $inside->where('center_id', $c->id);
            $b = self::breakdown($here);
            return [
                'center'   => $c,
                'inside'   => $b['persons'],
                'counts'   => $b,
                'served'   => $served->where('center_id', $c->id)->count(),
                'pct'      => $c->capacity ? (int) round($b['persons'] / $c->capacity * 100) : null,
            ];
        });

        $households = self::households($incident);

        return compact('stats', 'perCenter', 'households', 'insideCounts') + ['attention' => $rows->whereIn('status', ['missing', 'injured', 'deceased'])
            ->sortBy(fn ($e) => array_search($e->status, ['missing', 'injured', 'deceased']))->values()];
    }

    /**
     * Households in the affected zones and whether every member is accounted for:
     * complete (everyone has a status other than Missing), partial, or none recorded yet.
     */
    public static function households(BdrrmIncident $incident): array
    {
        $zones = $incident->zoneIds();
        $people = DB::table('eb_citizen as c')
            ->join('eb_family as f', 'f.id', '=', 'c.familyId')
            ->join('eb_household as h', 'h.id', '=', 'f.householdId')
            ->where('c.is_active', 1)->where('c.is_walkin', 0)->where('h.is_active', 1)
            ->when($zones, fn ($q) => $q->whereIn('h.addressId', $zones))
            ->when(ZoneAccess::ids(), fn ($q, $ids) => $q->whereIn('h.addressId', $ids))
            ->get(['c.id', 'c.fname', 'c.lname', 'c.suffix', 'f.householdId as hid', 'h.addressId as zone', 'h.citizenHeadId as head']);

        $status = BdrrmEvacuee::withoutGlobalScope(ZoneAccess::SCOPE)->where('incident_id', $incident->id)
            ->whereIn('citizen_id', $people->pluck('id'))->pluck('status', 'citizen_id');
        $zoneNames = Address::withoutGlobalScope(ZoneAccess::SCOPE)->pluck('description', 'id');

        $list = $people->groupBy('hid')->map(function ($m, $hid) use ($status) {
            $total = $m->count();
            $recorded = $m->filter(fn ($p) => isset($status[$p->id]))->count();
            $notOk = $m->filter(fn ($p) => ! (BdrrmEvacuee::STATUSES[$status[$p->id] ?? ''][2] ?? false));
            $head = $m->firstWhere('id', $m->first()->head) ?? $m->first();
            return [
                'id'       => (int) $hid,
                'code'     => 'HH-' . str_pad($hid, 5, '0', STR_PAD_LEFT),
                'head'     => trim($head->fname . ' ' . $head->lname . ' ' . $head->suffix),
                'head_id'  => (int) $head->id,
                'zone'     => (int) $m->first()->zone,
                'total'    => $total,
                'inside'   => $m->filter(fn ($p) => ($status[$p->id] ?? null) === 'inside')->count(),
                'state'    => $recorded === 0 ? 'none' : ($notOk->isEmpty() ? 'complete' : 'partial'),
                'missing'  => $notOk->map(fn ($p) => trim($p->fname . ' ' . $p->lname) . (($status[$p->id] ?? null) === 'missing' ? ' (missing)' : ''))->values()->all(),
            ];
        })->values();

        $perZone = $list->groupBy('zone')->map(fn ($g, $z) => [
            'name'     => $zoneNames[$z] ?? 'No zone',
            'total'    => $g->count(),
            'complete' => $g->where('state', 'complete')->count(),
            'partial'  => $g->where('state', 'partial')->count(),
            'none'     => $g->where('state', 'none')->count(),
            'inside'   => $g->sum('inside'),
            'hh_inside'=> $g->where('inside', '>', 0)->count(),
        ])->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();

        return [
            'total'    => $list->count(),
            'complete' => $list->where('state', 'complete')->count(),
            'partial'  => $list->where('state', 'partial')->count(),
            'none'     => $list->where('state', 'none')->count(),
            'perZone'  => $perZone,
            'partialList' => $list->where('state', 'partial')->sortBy('head', SORT_NATURAL | SORT_FLAG_CASE)->values()
                ->map(fn ($h) => $h + ['zone_name' => $zoneNames[$h['zone']] ?? 'No zone']),
        ];
    }
}
