<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\Citizen;
use App\Models\EduApplication;
use App\Models\EduProgram;
use App\Models\EduRelease;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Education Assistance beneficiaries: a citizen (student) in a program, the
 * checklist of requirements they submitted, their status and the releases.
 *
 * Status flow: For review → Approved / Waitlisted / Not approved → Released
 * (when assistance is handed over). Cancelled at any time. Approving needs
 * every required checklist item and a free slot.
 */
class EduApplicationController extends Controller
{
    public function index(Request $request)
    {
        $applications = $this->filtered($request)
            ->with(['citizen.addressZone', 'program.requirements', 'submitted', 'releases'])
            ->orderByDesc('id')->paginate(30)->withQueryString();

        $programs = EduProgram::ordered()->get(['id', 'name', 'school_year', 'term', 'status']);
        $zones    = Address::ordered()->get(['id', 'description']);

        return view('education.applications.index', compact('applications', 'programs', 'zones'));
    }

    /** Printable list (masterlist) using the same filters as the list. */
    public function print(Request $request)
    {
        $applications = $this->filtered($request)->with(['citizen.addressZone', 'program', 'releases'])->get()
            ->sortBy(fn ($a) => mb_strtolower(($a->citizen?->addressZone?->description ?? '') . ' ' . ($a->citizen?->lname ?? '') . ' ' . ($a->citizen?->fname ?? '')))->values();
        $settings = \App\Models\Setting::instance();
        $filters = collect([
            $request->program ? EduProgram::find($request->program)?->name : null,
            $request->zone ? Address::find($request->zone)?->description : null,
            $request->status ? (EduApplication::STATUSES[$request->status][0] ?? null) : null,
            $request->level ? (EduProgram::LEVELS[$request->level] ?? null) : null,
            $request->location ? (EduApplication::locationLabels()[$request->location] ?? null) : null,
        ])->filter()->implode(' · ');

        return view('education.applications.print', compact('applications', 'settings', 'filters'));
    }

    public function create(Request $request)
    {
        $application = new EduApplication([
            'program_id'      => $request->integer('program') ?: null,
            'school_location' => 'province',
        ]);
        $student = $request->filled('citizen')
            ? EducationController::citizenJson(Citizen::with('addressZone')->find((int) $request->citizen))
            : null;

        return view('education.applications.create', $this->formData($application) + ['student' => $student]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $program = EduProgram::findOrFail($data['program_id']);

        [$application, $changes] = DB::transaction(function () use ($data, $request, $program) {
            $a = EduApplication::create($data + ['status' => 'pending', 'created_by' => auth()->id(), 'updated_by' => auth()->id()]);
            return [$a, $this->syncChecklist($a, $program, (array) $request->input('submitted', []))];
        });

        $reqs = $changes['checked'];
        ActivityLog::record('created', 'edu_application', $application->id,
            "Added {$application->studentName()} to Education Assistance \"{$program->name}\""
            . ($reqs ? '. Requirements submitted: ' . implode(', ', $reqs) : '. No requirements submitted yet'));

        if ($request->input('after') === 'another') {
            return redirect()->route('education.applications.create', ['program' => $program->id])
                ->with('success', "{$application->studentName()} added to {$program->name}.");
        }
        return redirect()->route('education.applications.show', $application)->with('success', 'Beneficiary added.');
    }

    public function show(EduApplication $application)
    {
        $application->load(['citizen.addressZone', 'program.requirements', 'submitted', 'releases.creator', 'decider', 'creator']);
        $others = EduApplication::with('program:id,name,school_year')
            ->where('citizen_id', $application->citizen_id)->whereKeyNot($application->id)->latest()->get();

        return view('education.applications.show', compact('application', 'others'));
    }

    public function edit(EduApplication $application)
    {
        $application->load(['citizen.addressZone', 'program', 'submitted']);
        return view('education.applications.edit', $this->formData($application) + [
            'student' => EducationController::citizenJson($application->citizen),
        ]);
    }

    public function update(Request $request, EduApplication $application)
    {
        $data = $this->validated($request, $application);
        $changes = DB::transaction(function () use ($application, $data, $request) {
            $application->update($data + ['updated_by' => auth()->id()]);
            return $this->syncChecklist($application, $application->program, (array) $request->input('submitted', []));
        });

        ActivityLog::record('updated', 'edu_application', $application->id,
            "Updated Education Assistance record of {$application->studentName()}" . $this->describeChanges($changes));

        return redirect()->route('education.applications.show', $application)->with('success', 'Changes saved.');
    }

    public function destroy(EduApplication $application)
    {
        if ($application->releases()->exists()) {
            return back()->with('error', 'Assistance was already released to this student. Remove the releases first, or set the status to Cancelled.');
        }
        $name = $application->studentName();
        $programId = $application->program_id;
        $application->delete();
        ActivityLog::record('deleted', 'edu_application', $application->id, "Removed {$name} from Education Assistance");

        return redirect()->route('education.programs.show', $programId)->with('success', "{$name} removed.");
    }

    /** Tick or untick one checklist item (from the beneficiary page). JSON. */
    public function checklist(Request $request, EduApplication $application)
    {
        $request->validate(['requirement_id' => ['required', 'integer'], 'submitted' => ['required', 'boolean']]);
        $req = $application->program->requirements()->whereKey($request->requirement_id)->firstOrFail();

        $on  = $request->boolean('submitted');
        $had = $application->submitted()->whereKey($req->id)->exists();

        if ($on && !$had) {
            $application->submitted()->attach($req->id, ['checked_by' => auth()->id()]);
        } elseif (!$on && $had) {
            $application->submitted()->detach($req->id);
        }
        // Saved at once; logged only when it really changed (a double click doesn't log twice).
        if ($on !== $had) {
            ActivityLog::record('updated', 'edu_application', $application->id,
                ($on ? 'Requirement submitted' : 'Requirement removed') . ": \"{$req->name}\" for {$application->studentName()}"
                . " ({$application->program->name})");
        }

        $application->load(['program.requirements', 'submitted']);
        return response()->json($application->checklist());
    }

    /** Change the status: approve, waitlist, decline, cancel or back to review. */
    public function status(Request $request, EduApplication $application)
    {
        $request->validate([
            'status' => ['required', Rule::in(['pending', 'approved', 'waitlisted', 'rejected', 'cancelled'])],
            'note'   => ['nullable', 'string', 'max:500', Rule::requiredIf(in_array($request->status, ['rejected', 'cancelled'], true))],
        ], ['note.required' => 'Give the reason.']);

        $to = $request->status;
        $application->load(['program.requirements', 'submitted']);

        if ($application->status === 'released' && $to !== 'cancelled') {
            return back()->with('error', 'Assistance was already released. Remove the release first to change the status.');
        }
        if ($to === 'approved') {
            $missing = $application->checklist()['missing'];
            if ($missing) {
                return back()->with('error', 'Can’t approve yet. Still missing: ' . implode(', ', $missing) . '.');
            }
            $left = $application->program->slotsLeft();
            if ($left !== null && $left < 1 && $application->status !== 'approved') {
                return back()->with('error', 'All ' . $application->program->slots . ' slots are taken. Put the student on the waitlist instead.');
            }
        }

        $from = $application->statusLabel();
        $application->update([
            'status'      => $to,
            'status_note' => in_array($to, ['rejected', 'cancelled', 'waitlisted'], true) ? ($request->note ?: null) : null,
            'decided_by'  => auth()->id(),
            'decided_at'  => now(),
            'updated_by'  => auth()->id(),
        ]);
        ActivityLog::record($to === 'approved' ? 'approved' : 'updated', 'edu_application', $application->id,
            "{$application->studentName()}: {$from} → {$application->statusLabel()}" . ($request->note ? " ({$request->note})" : ''));

        return back()->with('success', "Status changed to {$application->statusLabel()}.");
    }

    public function storeRelease(Request $request, EduApplication $application)
    {
        $data = $request->validate([
            'amount'      => ['required', 'numeric', 'min:0', 'max:9999999'],
            'released_on' => ['required', 'date', 'before_or_equal:' . today()->toDateString()],
            'received_by' => ['nullable', 'string', 'max:255'],
            'reference'   => ['nullable', 'string', 'max:100'],
            'remarks'     => ['nullable', 'string', 'max:500'],
        ], ['released_on.before_or_equal' => 'The release date can’t be in the future.']);

        if (!in_array($application->status, ['approved', 'released'], true)) {
            return back()->with('error', 'Approve the student first before releasing the assistance.');
        }

        DB::transaction(function () use ($application, $data) {
            $application->releases()->create($data + [
                'received_by' => ($data['received_by'] ?? null) ?: $application->studentName(),
                'created_by'  => auth()->id(),
            ]);
            $application->update(['status' => 'released', 'updated_by' => auth()->id()]);
        });
        ActivityLog::record('released', 'edu_application', $application->id,
            'Released ₱' . number_format((float) $data['amount'], 2) . " education assistance to {$application->studentName()}");

        return back()->with('success', 'Release recorded.');
    }

    public function destroyRelease(EduApplication $application, EduRelease $release)
    {
        abort_unless($release->application_id === $application->id, 404);
        DB::transaction(function () use ($application, $release) {
            $release->delete();
            // No releases left: back to Approved.
            if ($application->status === 'released' && !$application->releases()->exists()) {
                $application->update(['status' => 'approved', 'updated_by' => auth()->id()]);
            }
        });
        ActivityLog::record('deleted', 'edu_application', $application->id,
            'Removed a ₱' . number_format((float) $release->amount, 2) . " release ({$release->released_on->format('M d, Y')}) of {$application->studentName()}");

        return back()->with('success', 'Release removed.');
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    private function filtered(Request $request)
    {
        return EduApplication::query()
            ->search($request->search)
            ->when($request->program, fn ($q, $p) => $q->where('program_id', $p))
            ->when($request->sy, fn ($q, $y) => $q->whereIn('program_id', EduProgram::where('school_year', $y)->select('id')))
            ->when($request->zone, fn ($q, $z) => $q->inZone($z))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s), fn ($q) => $request->boolean('all') ? $q : $q->whereIn('status', EduApplication::ACTIVE_STATUSES))
            ->when($request->level, fn ($q, $l) => $q->where('level', $l))
            ->when($request->location, fn ($q, $l) => $q->where('school_location', $l));
    }

    private function formData(EduApplication $application): array
    {
        // Programs to choose from: open ones, plus the record's own program.
        $programs = EduProgram::with('requirements')
            ->where(fn ($q) => $q->where('status', 'open')->when($application->program_id, fn ($w) => $w->orWhere('id', $application->program_id)))
            ->ordered()->get();

        // Schools typed before, for suggestions (picking one fills its address and location).
        $schools = EduApplication::withoutGlobalScope(\App\Support\ZoneAccess::SCOPE)
            ->select('school_name', 'school_address', 'school_location')
            ->orderByDesc('id')->limit(1000)->get()
            ->unique(fn ($s) => mb_strtolower(trim($s->school_name)))->take(300)
            ->map(fn ($s) => ['name' => $s->school_name, 'address' => $s->school_address, 'location' => $s->school_location])->values();

        return [
            'application' => $application,
            'programs'    => $programs,
            'schools'     => $schools,
            'locations'   => EduApplication::locationLabels(),
            'checked'     => $application->exists ? $application->submitted->pluck('id')->all() : [],
        ];
    }

    private function validated(Request $request, ?EduApplication $application = null): array
    {
        $request->validate([
            'program_id'       => [$application ? 'nullable' : 'required', 'integer'],
            'citizen_id'       => ['required', 'integer'],
            'level'            => ['required', Rule::in(array_keys(EduProgram::LEVELS))],
            'school_name'      => ['required', 'string', 'max:255'],
            'school_address'   => ['nullable', 'string', 'max:255'],
            'school_location'  => ['required', Rule::in(EduApplication::LOCATIONS)],
            'course'           => ['nullable', 'string', 'max:255'],
            'year_level'       => ['nullable', 'string', 'max:50'],
            'gwa'              => ['nullable', 'string', 'max:20'],
            'guardian_name'    => ['nullable', 'string', 'max:255'],
            'guardian_contact' => ['nullable', 'string', 'max:50'],
            'remarks'          => ['nullable', 'string', 'max:5000'],
            'submitted'        => ['nullable', 'array'],
        ], [
            'program_id.required' => 'Choose the Education Assistance program.',
            'citizen_id.required' => 'Pick the student from the citizen records.',
            'school_location.required' => 'Choose where the school is.',
        ], [
            'gwa' => 'general average', 'school_name' => 'school name',
        ]);

        // The program can't change after the student was added (the checklist belongs to it).
        $program = $application ? $application->program : EduProgram::find($request->integer('program_id'));
        if (!$program) {
            throw ValidationException::withMessages(['program_id' => 'Choose the Education Assistance program.']);
        }
        if (!$application && !$program->isOpen()) {
            throw ValidationException::withMessages(['program_id' => "{$program->name} is {$program->statusLabel()}. Open it again to add beneficiaries."]);
        }

        // The citizen must be one the user can see (active, in their zones).
        $citizen = Citizen::find($request->integer('citizen_id'));
        if (!$citizen && !($application && (int) $application->citizen_id === $request->integer('citizen_id'))) {
            throw ValidationException::withMessages(['citizen_id' => 'Pick the student from the citizen records.']);
        }

        if (!in_array($request->level, $program->levels ?? [], true)) {
            throw ValidationException::withMessages(['level' => "{$program->name} covers only: " . implode(', ', $program->levelLabels()) . '.']);
        }

        // One record per student per program.
        $dupe = EduApplication::withoutGlobalScope(\App\Support\ZoneAccess::SCOPE)
            ->where('program_id', $program->id)->where('citizen_id', $request->integer('citizen_id'))
            ->when($application, fn ($q) => $q->whereKeyNot($application->id))->first();
        if ($dupe) {
            throw ValidationException::withMessages(['citizen_id' => 'This student is already in ' . $program->name . ' (' . $dupe->statusLabel() . ').']);
        }

        return [
            'program_id'       => $program->id,
            'citizen_id'       => $request->integer('citizen_id'),
            'level'            => $request->level,
            'school_name'      => trim($request->school_name),
            'school_address'   => trim((string) $request->school_address) ?: null,
            'school_location'  => $request->school_location,
            'course'           => trim((string) $request->course) ?: null,
            'year_level'       => trim((string) $request->year_level) ?: null,
            'gwa'              => trim((string) $request->gwa) ?: null,
            'guardian_name'    => trim((string) $request->guardian_name) ?: null,
            'guardian_contact' => trim((string) $request->guardian_contact) ?: null,
            'remarks'          => trim((string) $request->remarks) ?: null,
        ];
    }

    /**
     * Make the ticked checklist items match the given requirement ids (only the program's own).
     * Items already ticked keep who ticked them and when. Returns the names checked / unchecked.
     */
    private function syncChecklist(EduApplication $application, EduProgram $program, array $ids): array
    {
        $names  = $program->requirements()->pluck('name', 'id');
        $want   = collect(array_map('intval', $ids))->filter(fn ($id) => $names->has($id))->unique();
        $have   = $application->submitted()->pluck('eb_edu_requirements.id');
        $add    = $want->diff($have)->values();
        $remove = $have->diff($want)->values();

        if ($add->isNotEmpty()) {
            $application->submitted()->attach($add->mapWithKeys(fn ($id) => [$id => ['checked_by' => auth()->id()]])->all());
        }
        if ($remove->isNotEmpty()) {
            $application->submitted()->detach($remove->all());
        }

        return [
            'checked'   => $add->map(fn ($id) => $names[$id])->all(),
            'unchecked' => $remove->map(fn ($id) => $names[$id] ?? "#{$id}")->all(),
        ];
    }

    /** ". Requirements submitted: A, B. Requirements removed: C" for the activity log. */
    private function describeChanges(array $changes): string
    {
        $out = '';
        if (!empty($changes['checked']))   $out .= '. Requirements submitted: ' . implode(', ', $changes['checked']);
        if (!empty($changes['unchecked'])) $out .= '. Requirements removed: ' . implode(', ', $changes['unchecked']);
        return $out;
    }
}
