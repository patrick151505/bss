<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Citizen;
use App\Models\EduApplication;
use App\Models\EduProgram;
use App\Models\EduRelease;
use Illuminate\Http\Request;

/**
 * Education Assistance dashboard (counts per zone, level, school location and
 * status) and the citizen picker used on the beneficiary form.
 */
class EducationController extends Controller
{
    public function dashboard(Request $request)
    {
        $programs    = EduProgram::ordered()->get();
        $schoolYears = $programs->pluck('school_year')->filter()->unique()->sortDesc()->values();
        $zones       = Address::orderBy('description')->get(['id', 'description']);

        $programId  = $request->integer('program') ?: null;
        $schoolYear = $programId ? null : ($request->input('sy') ?: null);
        $zoneId     = $request->integer('zone') ?: null;
        $program    = $programId ? $programs->firstWhere('id', $programId) : null;

        // Every number on the page uses the same filters.
        $base = fn () => EduApplication::query()
            ->when($programId, fn ($q) => $q->where('eb_edu_applications.program_id', $programId))
            ->when($schoolYear, fn ($q) => $q->whereIn('eb_edu_applications.program_id', EduProgram::where('school_year', $schoolYear)->select('id')))
            ->when($zoneId, fn ($q) => $q->inZone($zoneId));
        $active = fn () => $base()->whereIn('eb_edu_applications.status', EduApplication::ACTIVE_STATUSES);
        $ids    = fn () => $base()->select('eb_edu_applications.id');

        $byStatus = $base()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $amount   = (float) EduRelease::whereIn('application_id', $ids())->sum('amount');

        $stats = [
            'total'     => (int) $active()->count(),
            'pending'   => (int) ($byStatus['pending'] ?? 0),
            'approved'  => (int) ($byStatus['approved'] ?? 0),
            'released'  => (int) ($byStatus['released'] ?? 0),
            'amount'    => $amount,
            'slots'     => $program?->slots,
            'slotsLeft' => $program?->slotsLeft(),
        ];

        // ── Per zone ──
        $s = 'eb_edu_applications.status';
        $l = 'eb_edu_applications.school_location';
        $counts = $active()
            ->join('eb_citizen as zc', 'zc.id', '=', 'eb_edu_applications.citizen_id')
            ->selectRaw("zc.address as zone_id, COUNT(*) as total,
                SUM({$s} = 'pending') as pending, SUM({$s} = 'approved') as approved,
                SUM({$s} = 'waitlisted') as waitlisted, SUM({$s} = 'released') as released,
                SUM({$l} = 'province') as province, SUM({$l} = 'manila') as manila, SUM({$l} = 'other') as other")
            ->groupBy('zc.address')->get()->keyBy(fn ($r) => (int) $r->zone_id);
        $amounts = EduRelease::join('eb_edu_applications as ra', 'ra.id', '=', 'eb_edu_releases.application_id')
            ->join('eb_citizen as rc', 'rc.id', '=', 'ra.citizen_id')
            ->whereIn('ra.id', $ids())
            ->selectRaw('rc.address as zone_id, SUM(eb_edu_releases.amount) as total')
            ->groupBy('rc.address')->pluck('total', 'zone_id');

        $perZone = $zones
            ->when($zoneId, fn ($z) => $z->where('id', $zoneId))
            ->map(function ($z) use ($counts, $amounts) {
                $c = $counts[(int) $z->id] ?? null;
                return [
                    'id'       => $z->id, 'name' => $z->description,
                    'total'    => (int) ($c->total ?? 0),      'pending'  => (int) ($c->pending ?? 0),
                    'approved' => (int) ($c->approved ?? 0),   'waitlisted' => (int) ($c->waitlisted ?? 0),
                    'released' => (int) ($c->released ?? 0),
                    'province' => (int) ($c->province ?? 0),   'manila'   => (int) ($c->manila ?? 0), 'other' => (int) ($c->other ?? 0),
                    'amount'   => (float) ($amounts[$z->id] ?? 0),
                ];
            })->values();
        // Students whose citizen record has no zone.
        if (! $zoneId && ($c = $counts[0] ?? null) && $c->total) {
            $perZone->push(['id' => null, 'name' => 'No zone', 'total' => (int) $c->total, 'pending' => (int) $c->pending,
                'approved' => (int) $c->approved, 'waitlisted' => (int) $c->waitlisted, 'released' => (int) $c->released,
                'province' => (int) $c->province, 'manila' => (int) $c->manila, 'other' => (int) $c->other, 'amount' => (float) ($amounts[0] ?? $amounts[''] ?? 0)]);
        }

        // ── Charts ──
        $levelCounts = $active()->selectRaw('level, COUNT(*) as n')->groupBy('level')->pluck('n', 'level');
        $byLevel = collect(EduProgram::LEVELS_SHORT)->map(fn ($label, $key) => ['label' => $label, 'value' => (int) ($levelCounts[$key] ?? 0)])
            ->filter(fn ($r) => $r['value'] > 0)->values();

        $locCounts  = $active()->selectRaw('school_location, COUNT(*) as n')->groupBy('school_location')->pluck('n', 'school_location');
        $locLabels  = EduApplication::locationLabels();
        $byLocation = collect($locLabels)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'value' => (int) ($locCounts[$key] ?? 0)])
            ->filter(fn ($r) => $r['value'] > 0)->values();

        $statusChart = collect(EduApplication::STATUSES)->map(fn ($s, $key) => ['key' => $key, 'label' => $s[0], 'value' => (int) ($byStatus[$key] ?? 0)])
            ->filter(fn ($r) => $r['value'] > 0)->values();

        $topSchools = $active()->selectRaw('school_name, school_location, COUNT(*) as n')
            ->groupBy('school_name', 'school_location')->orderByDesc('n')->limit(10)->get();

        // Amount released per month, last 12 months.
        $months = collect(range(11, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
        $monthly = EduRelease::whereIn('application_id', $ids())
            ->where('released_on', '>=', $months->first()->toDateString())
            ->selectRaw("DATE_FORMAT(released_on, '%Y-%m') as ym, SUM(amount) as total")
            ->groupBy('ym')->pluck('total', 'ym');
        $byMonth = $months->map(fn ($m) => ['label' => $m->format('M Y'), 'value' => (float) ($monthly[$m->format('Y-m')] ?? 0)])->values();

        return view('education.dashboard', compact(
            'programs', 'schoolYears', 'zones', 'program', 'programId', 'schoolYear', 'zoneId',
            'stats', 'perZone', 'byLevel', 'byLocation', 'statusChart', 'topSchools', 'byMonth', 'locLabels'
        ));
    }

    /** Citizen picker: by name, contact or scanned Barangay ID, with their assistance so far. */
    public function citizens(Request $request)
    {
        $term = trim((string) $request->q);
        if (mb_strlen($term) < 2) return response()->json([]);

        $citizens = Citizen::with('addressZone')->searchName($term)
            ->orderBy('lname')->orderBy('fname')->limit(10)->get();

        return response()->json($citizens->map(fn ($c) => self::citizenJson($c))->values());
    }

    public static function citizenJson(?Citizen $c): ?array
    {
        if (! $c) return null;
        $apps = EduApplication::with('program:id,name,school_year')->where('citizen_id', $c->id)->latest()->limit(5)->get();
        return [
            'id'      => $c->id,
            'name'    => $c->full_name,
            'age'     => $c->age,
            'sex'     => $c->gender === null ? null : ((int) $c->gender === 1 ? 'Male' : 'Female'),
            'address' => $c->full_address,
            'zone'    => $c->addressZone?->description,
            'contact' => $c->contact,
            'qrcode'  => $c->qrcode ?? '',
            'photo'   => $c->profile_url,
            'history' => $apps->map(fn ($a) => [
                'program_id' => $a->program_id,
                'program'    => trim(($a->program?->name ?? 'Program') . ($a->program?->school_year ? ' (' . $a->program->school_year . ')' : '')),
                'status'     => $a->statusLabel(),
                'url'        => route('education.applications.show', $a),
            ])->values(),
        ];
    }
}
