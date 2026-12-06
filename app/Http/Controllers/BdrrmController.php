<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\BdrrmCenter;
use App\Models\BdrrmEvacuee;
use App\Models\BdrrmIncident;
use App\Support\Evacuation;
use App\Support\ZoneAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** BDRRM: incidents (with their dashboard) and evacuation centers. */
class BdrrmController extends Controller
{
    // ── Incidents ──────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $incidents = BdrrmIncident::withCount([
                'evacuees as inside_count' => fn ($q) => $q->where('status', 'inside'),
                'evacuees as missing_count' => fn ($q) => $q->where('status', 'missing'),
                'centers',
            ])
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("status = 'active' DESC")->orderByDesc('started_at')
            ->paginate(20)->withQueryString();

        return view('bdrrm.index', compact('incidents'));
    }

    public function create()
    {
        return view('bdrrm.form', $this->formData(new BdrrmIncident([
            'started_at' => now(), 'type' => 'typhoon', 'status' => 'active',
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $incident = BdrrmIncident::create($data + ['status' => 'active', 'created_by' => auth()->id(), 'updated_by' => auth()->id()]);
        $incident->centers()->sync($request->input('centers', []));
        ActivityLog::record('created', 'bdrrm', $incident->id, "Opened incident \"{$incident->name}\"");

        return redirect()->route('bdrrm.show', $incident)->with('success', 'Incident opened. You can now check in evacuees.');
    }

    public function show(BdrrmIncident $incident)
    {
        $incident->load('centers.zone', 'creator');
        return view('bdrrm.show', ['incident' => $incident] + Evacuation::overview($incident));
    }

    public function edit(BdrrmIncident $incident)
    {
        return view('bdrrm.form', $this->formData($incident->load('centers')));
    }

    public function update(Request $request, BdrrmIncident $incident)
    {
        $data = $this->validated($request);
        // A center with people still inside stays open.
        $keep = BdrrmEvacuee::withoutGlobalScope(ZoneAccess::SCOPE)->where('incident_id', $incident->id)
            ->where('status', 'inside')->distinct()->pluck('center_id')->filter()->all();
        $incident->update($data + ['updated_by' => auth()->id()]);
        $incident->centers()->sync(array_unique(array_merge(array_map('intval', $request->input('centers', [])), $keep)));
        ActivityLog::record('updated', 'bdrrm', $incident->id, "Updated incident \"{$incident->name}\"");

        $msg = 'Incident saved.' . ($keep && array_diff($keep, array_map('intval', $request->input('centers', []))) ? ' Centers with evacuees still inside were kept open.' : '');
        return redirect()->route('bdrrm.show', $incident)->with('success', $msg);
    }

    /** Close (everyone still inside is checked out as back home) or reopen. */
    public function status(Request $request, BdrrmIncident $incident)
    {
        $request->validate(['status' => ['required', Rule::in(array_keys(BdrrmIncident::STATUSES))]]);
        if ($request->status === 'closed') {
            $n = BdrrmEvacuee::withoutGlobalScope(ZoneAccess::SCOPE)->where('incident_id', $incident->id)->where('status', 'inside')
                ->update(['status' => 'went_home', 'checked_out_at' => now(), 'updated_by' => auth()->id(), 'updated_at' => now()]);
            $incident->update(['status' => 'closed', 'ended_at' => $incident->ended_at ?? now(), 'updated_by' => auth()->id()]);
            ActivityLog::record('updated', 'bdrrm', $incident->id, "Closed incident \"{$incident->name}\"" . ($n ? " ({$n} checked out as back home)" : ''));
            return back()->with('success', 'Incident closed.' . ($n ? " {$n} still inside were checked out as back home." : ''));
        }
        $incident->update(['status' => 'active', 'ended_at' => null, 'updated_by' => auth()->id()]);
        ActivityLog::record('updated', 'bdrrm', $incident->id, "Reopened incident \"{$incident->name}\"");
        return back()->with('success', 'Incident reopened.');
    }

    public function destroy(BdrrmIncident $incident)
    {
        $incident->delete();
        ActivityLog::record('deleted', 'bdrrm', $incident->id, "Deleted incident \"{$incident->name}\"");
        return redirect()->route('bdrrm.index')->with('success', 'Incident deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:150'],
            'type'        => ['required', Rule::in(array_keys(BdrrmIncident::TYPES))],
            'alert_level' => ['nullable', 'string', 'max:100'],
            'started_at'  => ['required', 'date'],
            'ended_at'    => ['nullable', 'date', 'after_or_equal:started_at'],
            'zones'       => ['nullable', 'array'],
            'zones.*'     => ['integer', 'exists:eb_address,id'],
            'centers'     => ['nullable', 'array'],
            'centers.*'   => ['integer', 'exists:eb_bdrrm_centers,id'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], ['ended_at.after_or_equal' => 'The end must be after the start.']);
        $data['zones'] = array_values(array_unique(array_map('intval', $data['zones'] ?? [])));
        unset($data['centers']);
        return $data;
    }

    private function formData(BdrrmIncident $incident): array
    {
        return [
            'incident' => $incident,
            'zones'    => Address::withoutGlobalScope(ZoneAccess::SCOPE)->orderBy('description')->get(['id', 'description']),
            'centers'  => BdrrmCenter::with('zone')->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $incident->exists ? $incident->centers->pluck('id') : []))
                ->orderBy('name')->get(),
        ];
    }

    // ── Evacuation centers ─────────────────────────────────────────────────

    public function centers()
    {
        $centers = BdrrmCenter::with('zone')->withCount('incidents')->orderByDesc('is_active')->orderBy('name')->get();
        $zones = Address::withoutGlobalScope(ZoneAccess::SCOPE)->orderBy('description')->get(['id', 'description']);
        return view('bdrrm.centers', compact('centers', 'zones'));
    }

    public function storeCenter(Request $request)
    {
        $center = BdrrmCenter::create($this->centerData($request) + ['is_active' => true]);
        ActivityLog::record('created', 'bdrrm', $center->id, "Added evacuation center \"{$center->name}\"");
        return back()->with('success', 'Evacuation center added.');
    }

    public function updateCenter(Request $request, BdrrmCenter $center)
    {
        $center->update($this->centerData($request) + ['is_active' => $request->boolean('is_active')]);
        ActivityLog::record('updated', 'bdrrm', $center->id, "Updated evacuation center \"{$center->name}\"");
        return back()->with('success', 'Evacuation center saved.');
    }

    public function destroyCenter(BdrrmCenter $center)
    {
        if ($center->incidents()->exists()) {
            $center->update(['is_active' => false]);
            return back()->with('success', 'This center was used in an incident, so it was hidden instead of deleted.');
        }
        $center->delete();
        ActivityLog::record('deleted', 'bdrrm', $center->id, "Deleted evacuation center \"{$center->name}\"");
        return back()->with('success', 'Evacuation center deleted.');
    }

    private function centerData(Request $request): array
    {
        return $request->validate([
            'name'           => ['required', 'string', 'max:150'],
            'zone_id'        => ['nullable', 'integer', 'exists:eb_address,id'],
            'address'        => ['nullable', 'string', 'max:255'],
            'capacity'       => ['nullable', 'integer', 'min:1', 'max:100000'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'contact_number' => ['nullable', 'string', 'max:50'],
        ]);
    }
}
