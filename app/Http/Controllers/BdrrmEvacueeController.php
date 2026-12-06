<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\BdrrmEvacuee;
use App\Models\BdrrmIncident;
use App\Models\Citizen;
use App\Support\Evacuation;
use App\Support\ZoneAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Check-in at an evacuation center (scan an ID → the whole household → tick who is here,
 * say where the others are), non-residents, and the evacuee list with check-out / transfer.
 */
class BdrrmEvacueeController extends Controller
{
    // ── Check-in screen ────────────────────────────────────────────────────

    public function checkin(Request $request, BdrrmIncident $incident)
    {
        $incident->load('centers');
        $center = $incident->centers->firstWhere('id', $request->integer('center')) ?? ($incident->centers->count() === 1 ? $incident->centers->first() : null);
        $insideHere = $center ? BdrrmEvacuee::where('incident_id', $incident->id)->where('center_id', $center->id)->where('status', 'inside')->count() : 0;
        $recent = $center ? BdrrmEvacuee::with('citizen')->where('incident_id', $incident->id)->where('center_id', $center->id)
            ->where('status', 'inside')->latest('updated_at')->limit(10)->get() : collect();

        $stats = $center ? $this->centerStats($incident, $center->id) : null;

        return view('bdrrm.checkin', compact('incident', 'center', 'insideHere', 'recent', 'stats'));
    }

    /** Scan (exact QR) → the household card; typed name → a short list of people. */
    public function lookup(Request $request, BdrrmIncident $incident)
    {
        $term = trim((string) $request->q);
        if (mb_strlen($term) < 2) return response()->json(['people' => []]);

        $exact = Citizen::where('qrcode', $term)->first();
        if ($exact) {
            return response()->json(['unit' => Evacuation::unitFor($incident, $exact), 'scanned' => true]);
        }

        $people = Citizen::with('addressZone')->searchName($term)->orderBy('lname')->orderBy('fname')->limit(8)->get();
        $records = BdrrmEvacuee::withoutGlobalScope(ZoneAccess::SCOPE)->with('center')->where('incident_id', $incident->id)
            ->whereIn('citizen_id', $people->pluck('id'))->get()->keyBy('citizen_id');

        return response()->json(['people' => $people->map(fn ($c) => [
            'id'     => $c->id,
            'name'   => $c->full_name,
            'detail' => collect([$c->age !== null ? $c->age . ' yrs' : null, $c->addressZone?->description])->filter()->implode(' · '),
            'status' => isset($records[$c->id]) ? $records[$c->id]->statusLabel() : null,
        ])->values()]);
    }

    /** The household card for one person (picked from the name list). */
    public function unit(Request $request, BdrrmIncident $incident)
    {
        $citizen = Citizen::findOrFail($request->integer('citizen'));
        return response()->json(['unit' => Evacuation::unitFor($incident, $citizen)]);
    }

    /**
     * Save the household card. members[citizen_id] = [status, pregnant, lactating] where status is
     *   here = checked in at this center · keep = no change · clear = not recorded (removes the record)
     *   or one of BdrrmEvacuee::AWAY (safe with relatives, missing …).
     */
    public function save(Request $request, BdrrmIncident $incident)
    {
        $incident->load('centers');
        $data = $request->validate([
            'anchor'                => ['required', 'integer'],
            'center_id'             => ['nullable', 'integer'],
            'members'               => ['required', 'array'],
            'members.*.status'      => ['nullable', Rule::in(array_merge(['here', 'keep', 'clear'], BdrrmEvacuee::AWAY))],
            'members.*.pregnant'    => ['nullable', 'boolean'],
            'members.*.lactating'   => ['nullable', 'boolean'],
        ]);
        $fail = fn (string $m) => response()->json(['ok' => false, 'message' => $m], 422);

        if (! $incident->isActive()) return $fail('This incident is closed. Reopen it to check people in.');
        $center = $incident->centers->firstWhere('id', (int) ($data['center_id'] ?? 0));
        $wantsHere = collect($data['members'])->contains(fn ($m) => ($m['status'] ?? null) === 'here');
        if ($wantsHere && ! $center) return $fail('Choose the evacuation center first.');

        // Only members of the scanned person's household can be saved.
        $anchor = Citizen::findOrFail($data['anchor']);
        $unit = Evacuation::unitFor($incident, $anchor);
        $members = $unit['families']->flatMap(fn ($f) => $f['members']->map(fn ($m) => $m + ['family_id' => $f['id']]))->keyBy('id');

        $done = ['here' => [], 'away' => 0, 'removed' => 0];
        DB::transaction(function () use ($data, $members, $incident, $center, $unit, &$done) {
            foreach ($data['members'] as $cid => $m) {
                $cid = (int) $cid;
                if (! $members->has($cid)) continue;
                $status = $m['status'] ?? 'keep';
                $row = BdrrmEvacuee::withoutGlobalScope(ZoneAccess::SCOPE)->where('incident_id', $incident->id)->where('citizen_id', $cid)->first();

                if ($status === 'clear') {
                    if ($row) { $row->delete(); $done['removed']++; }
                    continue;
                }
                $flags = ['is_pregnant' => (bool) ($m['pregnant'] ?? false), 'is_lactating' => (bool) ($m['lactating'] ?? false)];
                if ($status === 'keep') {
                    if ($row) $row->update($flags + ['updated_by' => auth()->id()]);
                    continue;
                }

                $row ??= new BdrrmEvacuee(['incident_id' => $incident->id, 'citizen_id' => $cid, 'recorded_by' => auth()->id()]);
                $row->fill($flags + [
                    'family_id'    => $members[$cid]['family_id'],
                    'household_id' => $unit['household_id'],
                    'zone_id'      => $unit['zone_id'],
                    'updated_by'   => auth()->id(),
                ]);
                if ($status === 'here') {
                    $row->fill(['status' => 'inside', 'center_id' => $center->id, 'checked_out_at' => null]);
                    $row->checked_in_at ??= now();
                    $done['here'][] = $members[$cid]['name'];
                } else {
                    if ($row->status === 'inside' && $row->exists) $row->checked_out_at = now();
                    $row->status = $status;
                    $done['away']++;
                }
                $row->save();
            }
        });

        $parts = array_filter([
            $done['here'] ? count($done['here']) . ' checked in at ' . $center->name : null,
            $done['away'] ? $done['away'] . ' marked elsewhere' : null,
            $done['removed'] ? $done['removed'] . ' record(s) cleared' : null,
        ]);
        if ($parts) {
            ActivityLog::record('updated', 'bdrrm', $incident->id, "Evacuation \"{$incident->name}\": {$unit['title']} — " . implode(', ', $parts),
                ['household_id' => $unit['household_id'], 'checked_in' => $done['here'], 'center_id' => $center?->id]);
        }

        return response()->json([
            'ok'      => true,
            'message' => $parts ? ucfirst(implode(', ', $parts)) . '.' : 'Nothing changed.',
            'unit'    => Evacuation::unitFor($incident, $anchor),
            'here'    => $center ? BdrrmEvacuee::where('incident_id', $incident->id)->where('center_id', $center->id)->where('status', 'inside')->count() : 0,
            'stats'   => $center ? $this->centerStats($incident, $center->id) : null,
            'names'   => $done['here'],
        ]);
    }

    /** A person who is not in the citizen records (visitor, from another barangay). */
    public function nonResident(Request $request, BdrrmIncident $incident)
    {
        $incident->load('centers');
        $data = $request->validate([
            'center_id'    => ['required', 'integer', Rule::in($incident->centers->pluck('id'))],
            'name'         => ['required', 'string', 'max:150'],
            'age'          => ['nullable', 'integer', 'min:0', 'max:130'],
            'sex'          => ['nullable', Rule::in([1, 2])],
            'origin'       => ['nullable', 'string', 'max:255'],
            'family_label' => ['nullable', 'string', 'max:150'],
            'is_pregnant'  => ['nullable', 'boolean'],
            'is_lactating' => ['nullable', 'boolean'],
        ], ['center_id.required' => 'Choose the evacuation center first.', 'center_id.in' => 'Choose the evacuation center first.']);
        if (! $incident->isActive()) return back()->with('error', 'This incident is closed.');

        $center = $incident->centers->firstWhere('id', (int) $data['center_id']);
        $e = BdrrmEvacuee::create($data + [
            'incident_id' => $incident->id, 'zone_id' => $center->zone_id, 'status' => 'inside', 'checked_in_at' => now(),
            'is_pregnant' => $request->boolean('is_pregnant'), 'is_lactating' => $request->boolean('is_lactating'),
            'recorded_by' => auth()->id(), 'updated_by' => auth()->id(),
        ]);
        ActivityLog::record('created', 'bdrrm', $incident->id, "Evacuation \"{$incident->name}\": non-resident {$e->name} checked in at {$center->name}", ['evacuee_id' => $e->id]);

        return redirect()->route('bdrrm.checkin', [$incident, 'center' => $center->id])->with('success', "{$e->name} checked in at {$center->name}.");
    }

    /** Who is inside one center now: households, families, persons and each group (for the check-in stat bar). */
    private function centerStats(BdrrmIncident $incident, int $centerId): array
    {
        $inside = BdrrmEvacuee::with('citizen:id,bday,gender,is_pwd,is_soloparents')
            ->where('incident_id', $incident->id)->where('center_id', $centerId)->where('status', 'inside')->get();
        $b = Evacuation::breakdown($inside);
        $g = $b['groups'];
        return [
            'persons'    => $b['persons'],
            'households' => $b['households'],
            'families'   => $b['families'],
            'male'       => $b['male'],
            'female'     => $b['female'],
            'senior'     => $g['senior']['persons'],
            'pwd'        => $g['pwd']['persons'],
            'children'   => $b['children']['persons'],
            'under5'     => $g['infant']['persons'] + $g['toddler']['persons'],
            'infant'     => $g['infant']['persons'],
            'pregnant'   => $g['pregnant']['persons'],
            'lactating'  => $g['lactating']['persons'],
            'solo'       => $g['solo']['persons'],
            'non_resident' => $inside->whereNull('citizen_id')->count(),
        ];
    }

    // ── Evacuee list ───────────────────────────────────────────────────────

    public function index(Request $request, BdrrmIncident $incident)
    {
        $incident->load('centers');
        $evacuees = $this->filtered($request, $incident)->paginate(50)->withQueryString();
        $zones = Address::orderBy('description')->get(['id', 'description']);
        return view('bdrrm.evacuees', compact('incident', 'evacuees', 'zones'));
    }

    public function print(Request $request, BdrrmIncident $incident)
    {
        $incident->load('centers');
        $evacuees = $this->filtered($request, $incident)->get();
        $settings = \App\Models\Setting::instance();
        $center = $incident->centers->firstWhere('id', $request->integer('center'));
        ActivityLog::record('printed', 'bdrrm', $incident->id, "Printed evacuee list of \"{$incident->name}\"" . ($center ? " ({$center->name})" : ''));
        return view('bdrrm.print', compact('incident', 'evacuees', 'settings', 'center'));
    }

    /** Check out, transfer or set the status of the ticked evacuees. */
    public function move(Request $request, BdrrmIncident $incident)
    {
        $incident->load('centers');
        $data = $request->validate([
            'ids'       => ['required', 'array'],
            'ids.*'     => ['integer'],
            'action'    => ['required', Rule::in(array_merge(['transfer', 'remove'], BdrrmEvacuee::AWAY))],
            'center_id' => ['nullable', 'required_if:action,transfer', 'integer', Rule::in($incident->centers->pluck('id'))],
        ], ['ids.required' => 'Tick at least one person.', 'center_id.required_if' => 'Choose the center to transfer to.']);
        if (! $incident->isActive() && $data['action'] === 'transfer') return back()->with('error', 'This incident is closed.');

        $rows = BdrrmEvacuee::where('incident_id', $incident->id)->whereIn('id', $data['ids'])->get();
        foreach ($rows as $r) {
            if ($data['action'] === 'remove') { $r->delete(); continue; }
            if ($data['action'] === 'transfer') {
                $r->fill(['status' => 'inside', 'center_id' => (int) $data['center_id'], 'checked_out_at' => null]);
                $r->checked_in_at ??= now();
            } else {
                if ($r->status === 'inside') $r->checked_out_at = now();
                $r->status = $data['action'];
            }
            $r->updated_by = auth()->id();
            $r->save();
        }

        $what = match ($data['action']) {
            'transfer' => 'transferred to ' . $incident->centers->firstWhere('id', (int) $data['center_id'])->name,
            'remove'   => 'removed from the list',
            default    => 'marked ' . mb_strtolower(BdrrmEvacuee::STATUSES[$data['action']][0]),
        };
        ActivityLog::record('updated', 'bdrrm', $incident->id, "Evacuation \"{$incident->name}\": {$rows->count()} {$what}", ['ids' => $rows->pluck('id')->all()]);

        return back()->with('success', $rows->count() . ' ' . ($rows->count() === 1 ? 'person' : 'people') . " {$what}.");
    }

    private function filtered(Request $request, BdrrmIncident $incident)
    {
        $status = $request->input('status', 'inside');
        return BdrrmEvacuee::with(['citizen.addressZone', 'center', 'zone', 'household', 'recorder'])
            ->where('incident_id', $incident->id)
            ->when($status && $status !== 'all', fn ($q) => $status === 'away'
                ? $q->where('status', '!=', 'inside')
                : $q->where('status', $status))
            ->when($request->integer('center'), fn ($q, $c) => $q->where('center_id', $c))
            ->when($request->integer('zone'), fn ($q, $z) => $q->where('zone_id', $z))
            ->when($request->type === 'resident', fn ($q) => $q->whereNotNull('citizen_id'))
            ->when($request->type === 'non_resident', fn ($q) => $q->whereNull('citizen_id'))
            ->when(trim((string) $request->search), function ($q, $s) {
                $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")
                    ->orWhereIn('citizen_id', Citizen::withoutGlobalScopes()->searchName($s)->select('id')));
            })
            // Households together: by household, then family, then name.
            ->orderByRaw('household_id IS NULL, household_id, family_id, citizen_id IS NULL, id');
    }
}
