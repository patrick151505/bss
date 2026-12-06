<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\EduApplication;
use App\Models\EduProgram;
use App\Models\EduRelease;
use App\Models\EduRequirement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Education Assistance programs: amount per release, slots, school levels,
 * and the checklist of requirements students must submit.
 */
class EduProgramController extends Controller
{
    public function index(Request $request)
    {
        $programs = EduProgram::withCount([
                'applications as beneficiaries_count' => fn ($q) => $q->whereIn('status', EduApplication::ACTIVE_STATUSES),
                'applications as pending_count'       => fn ($q) => $q->where('status', 'pending'),
                'applications as slots_used'          => fn ($q) => $q->withoutGlobalScope(\App\Support\ZoneAccess::SCOPE)->whereIn('status', EduProgram::SLOT_STATUSES),
                'requirements',
            ])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->sy, fn ($q, $y) => $q->where('school_year', $y))
            ->when($request->search, fn ($q, $t) => $q->where('name', 'like', "%{$t}%"))
            ->ordered()->paginate(20)->withQueryString();

        $released = EduRelease::join('eb_edu_applications as a', 'a.id', '=', 'eb_edu_releases.application_id')
            ->whereIn('a.id', EduApplication::select('id'))
            ->whereIn('a.program_id', $programs->pluck('id'))
            ->groupBy('a.program_id')->selectRaw('a.program_id, SUM(eb_edu_releases.amount) as total')->pluck('total', 'program_id');

        $schoolYears = EduProgram::whereNotNull('school_year')->distinct()->orderByDesc('school_year')->pluck('school_year');

        return view('education.programs.index', compact('programs', 'released', 'schoolYears'));
    }

    public function create()
    {
        $program = new EduProgram([
            'status' => 'open',
            'term'   => 'Whole year',
            'levels' => array_keys(EduProgram::LEVELS),
            'school_year' => $this->currentSchoolYear(),
        ]);
        $requirements = collect(EduRequirement::DEFAULTS)->map(fn ($r) => ['id' => null, 'name' => $r[0], 'is_required' => $r[1]]);

        return view('education.programs.create', compact('program', 'requirements'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $program = DB::transaction(function () use ($data, $request) {
            $program = EduProgram::create($data + ['created_by' => auth()->id(), 'updated_by' => auth()->id()]);
            $this->saveRequirements($program, $request->input('requirements', []));
            return $program;
        });

        ActivityLog::record('created', 'edu_program', $program->id, "Created Education Assistance program \"{$program->name}\"");

        return redirect()->route('education.programs.show', $program)->with('success', 'Program created. You can now add beneficiaries.');
    }

    public function show(Request $request, EduProgram $program)
    {
        $program->load('requirements');

        $applications = $program->applications()
            ->with(['citizen.addressZone', 'submitted', 'releases'])
            ->search($request->search)
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->zone, fn ($q, $z) => $q->inZone($z))
            ->when($request->level, fn ($q, $l) => $q->where('level', $l))
            ->when($request->location, fn ($q, $l) => $q->where('school_location', $l))
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'waitlisted', 'released', 'rejected', 'cancelled')")
            ->latest()->paginate(50)->withQueryString();
        // The checklist helper reads program.requirements: reuse the loaded program.
        $applications->getCollection()->each->setRelation('program', $program);

        $counts = $program->applications()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $released = (float) EduRelease::whereIn('application_id', $program->applications()->select('id'))->sum('amount');
        $zones = Address::orderBy('description')->get(['id', 'description']);

        return view('education.programs.show', compact('program', 'applications', 'counts', 'released', 'zones'));
    }

    public function edit(EduProgram $program)
    {
        $program->load('requirements');
        $requirements = $program->requirements->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'is_required' => $r->is_required]);

        return view('education.programs.edit', compact('program', 'requirements'));
    }

    public function update(Request $request, EduProgram $program)
    {
        $data = $this->validated($request, $program);
        DB::transaction(function () use ($program, $data, $request) {
            $program->update($data + ['updated_by' => auth()->id()]);
            $this->saveRequirements($program, $request->input('requirements', []));
        });

        ActivityLog::record('updated', 'edu_program', $program->id, "Updated Education Assistance program \"{$program->name}\"");

        return redirect()->route('education.programs.show', $program)->with('success', 'Changes saved.');
    }

    public function destroy(EduProgram $program)
    {
        $count = EduApplication::withoutGlobalScope(\App\Support\ZoneAccess::SCOPE)->where('program_id', $program->id)->count();
        if ($count) {
            return back()->with('error', "This program has {$count} beneficiar" . ($count === 1 ? 'y' : 'ies') . '. Remove them first, or set the program to Finished instead.');
        }
        $program->delete();
        ActivityLog::record('deleted', 'edu_program', $program->id, "Deleted Education Assistance program \"{$program->name}\"");

        return redirect()->route('education.programs.index')->with('success', 'Program deleted.');
    }

    /**
     * Release the assistance to many approved beneficiaries at once (payout day).
     * Each gets one release of the program amount, received by themselves.
     */
    public function release(Request $request, EduProgram $program)
    {
        $request->validate([
            'ids'         => ['required', 'array', 'min:1'],
            'ids.*'       => ['integer'],
            'released_on' => ['required', 'date', 'before_or_equal:' . today()->toDateString()],
            'amount'      => ['required', 'numeric', 'min:0', 'max:9999999'],
            'reference'   => ['nullable', 'string', 'max:100'],
        ], [
            'ids.required' => 'Tick at least one approved beneficiary.',
            'released_on.before_or_equal' => 'The release date can’t be in the future.',
        ]);

        $apps = $program->applications()->with('citizen')->whereIn('id', $request->ids)->where('status', 'approved')->get();
        if ($apps->isEmpty()) {
            return back()->with('error', 'Only approved beneficiaries can be released. None of the ticked ones are approved.');
        }

        DB::transaction(function () use ($apps, $request) {
            foreach ($apps as $a) {
                $a->releases()->create([
                    'amount'      => $request->amount,
                    'released_on' => $request->released_on,
                    'received_by' => $a->studentName(),
                    'reference'   => $request->reference,
                    'created_by'  => auth()->id(),
                ]);
                $a->update(['status' => 'released', 'updated_by' => auth()->id()]);
                ActivityLog::record('released', 'edu_application', $a->id,
                    'Released ₱' . number_format((float) $request->amount, 2) . " education assistance to {$a->studentName()}");
            }
        });

        $skipped = count($request->ids) - $apps->count();
        return back()->with('success', $apps->count() . ' beneficiar' . ($apps->count() === 1 ? 'y' : 'ies') . ' marked as released.'
            . ($skipped ? " {$skipped} skipped because they are not approved." : ''));
    }

    /** Printable list of the program's beneficiaries with a signature column (payroll / acknowledgment). */
    public function print(Request $request, EduProgram $program)
    {
        $statuses = (array) ($request->input('status') ? [$request->input('status')] : ['approved', 'released']);
        $applications = $program->applications()->with(['citizen.addressZone', 'releases'])
            ->whereIn('status', $statuses)
            ->when($request->zone, fn ($q, $z) => $q->inZone($z))
            ->get()
            ->sortBy(fn ($a) => mb_strtolower(($a->citizen?->lname ?? '') . ' ' . ($a->citizen?->fname ?? '')))->values();
        $zone = $request->zone ? Address::find($request->zone)?->description : null;
        $settings = \App\Models\Setting::instance();

        return view('education.programs.print', compact('program', 'applications', 'settings', 'zone', 'statuses'));
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    private function validated(Request $request, ?EduProgram $program = null): array
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'school_year' => ['nullable', 'string', 'max:20'],
            'term'        => ['nullable', Rule::in(EduProgram::TERMS)],
            'amount'      => ['required', 'numeric', 'min:0', 'max:9999999'],
            'slots'       => ['nullable', 'integer', 'min:1', 'max:100000'],
            'levels'      => ['required', 'array', 'min:1'],
            'levels.*'    => [Rule::in(array_keys(EduProgram::LEVELS))],
            'description' => ['nullable', 'string', 'max:5000'],
            'status'      => ['required', Rule::in(array_keys(EduProgram::STATUSES))],
            'requirements'               => ['nullable', 'array', 'max:40'],
            'requirements.*.name'        => ['nullable', 'string', 'max:255'],
        ], [
            'levels.required' => 'Tick at least one school level this program covers.',
        ], [
            'amount' => 'amount per release',
        ]);

        // Slots can't go below the beneficiaries already approved or released.
        if ($program && ($data['slots'] ?? null) !== null && ($used = $program->slotsUsed()) > $data['slots']) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'slots' => "{$used} beneficiaries are already approved or released, so slots can’t be less than {$used}.",
            ]);
        }

        // Keep levels in the standard order.
        $data['levels'] = array_values(array_intersect(array_keys(EduProgram::LEVELS), $data['levels']));
        unset($data['requirements']);
        return $data;
    }

    /** Save the checklist rows in the order given; rows left out are removed (with their ticks). */
    private function saveRequirements(EduProgram $program, $rows): void
    {
        $keep = [];
        $order = 0;
        foreach ((array) $rows as $r) {
            $name = trim((string) ($r['name'] ?? ''));
            if ($name === '') continue;
            $attrs = ['name' => $name, 'is_required' => !empty($r['is_required']), 'sort_order' => $order++];
            $existing = !empty($r['id']) ? $program->requirements()->whereKey((int) $r['id'])->first() : null;
            if ($existing) {
                $existing->update($attrs);
                $keep[] = $existing->id;
            } else {
                $keep[] = $program->requirements()->create($attrs)->id;
            }
        }
        $program->requirements()->whereNotIn('id', $keep)->delete();
    }

    /** "2026-2027": the school year starts in June. */
    private function currentSchoolYear(): string
    {
        $y = now()->month >= 6 ? now()->year : now()->year - 1;
        return $y . '-' . ($y + 1);
    }
}
