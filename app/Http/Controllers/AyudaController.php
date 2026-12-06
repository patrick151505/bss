<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\Ayuda;
use App\Models\AyudaRecipient;
use App\Models\Citizen;
use App\Models\InventoryItem;
use App\Models\InventoryStockIn;
use App\Models\Tag;
use App\Support\AyudaRules;
use App\Support\ZoneAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Ayuda (aid distribution).
 *
 * 1. Create the ayuda: what is given, per citizen / family / household, and the rules.
 * 2. Generate the recipient list from the rules (a snapshot; can be updated, and people
 *    can be added or removed by hand).
 * 3. Start distributing: scan the Barangay ID (or search) and mark claimed. Each unit
 *    can claim once. Per family / household, the ayuda decides whether only the head
 *    or any member (for the head) can claim.
 * 4. Close it when done. The page shows the per-zone report all along.
 */
class AyudaController extends Controller
{
    public function index(Request $request)
    {
        $ayudas = Ayuda::with('items')->withCount([
                'recipients',
                'recipients as claimed_count' => fn ($q) => $q->whereNotNull('claimed_at'),
            ])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->search, fn ($q, $t) => $q->where('name', 'like', "%{$t}%"))
            ->orderByRaw("FIELD(status, 'open', 'draft', 'closed')")->orderByDesc('distribution_date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('ayuda.index', compact('ayudas'));
    }

    public function create()
    {
        $ayuda = new Ayuda(['aid_type' => 'cash', 'unit' => 'citizen', 'claim_by' => 'any', 'status' => 'draft', 'rules' => ['match' => 'any'], 'distribution_date' => today()]);
        return view('ayuda.create', $this->formData($ayuda));
    }

    public function store(Request $request)
    {
        [$data, $items] = $this->validated($request);
        $ayuda = DB::transaction(function () use ($data, $items) {
            $ayuda = Ayuda::create($data + ['status' => 'draft', 'created_by' => auth()->id(), 'updated_by' => auth()->id()]);
            $this->saveItems($ayuda, $items);
            return $ayuda;
        });
        ActivityLog::record('created', 'ayuda', $ayuda->id, "Created ayuda \"{$ayuda->name}\"");

        // Make the list right away so staff can see who is on it.
        $res = $this->syncList($ayuda);
        return redirect()->route('ayuda.show', $ayuda)
            ->with('success', "Ayuda created. {$ayuda->unitCount($res['added'])} " . ($res['added'] === 1 ? 'qualifies and was' : 'qualify and were') . ' put on the list.');
    }

    public function show(Request $request, Ayuda $ayuda)
    {
        $recipients = $ayuda->recipients()
            ->with(['citizen.addressZone', 'claimedBy', 'zone', 'releaser'])
            ->when($request->zone, fn ($q, $z) => $q->where('eb_ayuda_recipients.zone_id', $z))
            ->when($request->claimed === 'yes', fn ($q) => $q->whereNotNull('eb_ayuda_recipients.claimed_at'))
            ->when($request->claimed === 'no', fn ($q) => $q->whereNull('eb_ayuda_recipients.claimed_at'))
            ->when($request->search, fn ($q, $t) => $q->whereIn('eb_ayuda_recipients.citizen_id', Citizen::withoutGlobalScope('active')->searchName($t)->select('id')))
            ->leftJoin('eb_citizen as rc', 'rc.id', '=', 'eb_ayuda_recipients.citizen_id')
            ->orderByRaw('eb_ayuda_recipients.claimed_at IS NOT NULL')->orderBy('rc.lname')->orderBy('rc.fname')
            ->select('eb_ayuda_recipients.*')
            ->paginate(50)->withQueryString();

        $perZone = $this->perZone($ayuda);
        $totals = [
            'total'   => $perZone->sum('total'),
            'claimed' => $perZone->sum('claimed'),
        ];
        $totals['left'] = $totals['total'] - $totals['claimed'];
        $totals['amount'] = $ayuda->givesCash() ? $totals['claimed'] * (float) $ayuda->amount : 0;
        $zones = Address::orderBy('description')->get(['id', 'description']);
        $stock = $this->stockSummary($ayuda, $totals);

        return view('ayuda.show', compact('ayuda', 'recipients', 'perZone', 'totals', 'zones', 'stock'));
    }

    public function edit(Ayuda $ayuda)
    {
        return view('ayuda.edit', $this->formData($ayuda));
    }

    public function update(Request $request, Ayuda $ayuda)
    {
        [$data, $items] = $this->validated($request);
        $hasList = AyudaRecipient::withoutGlobalScope(ZoneAccess::SCOPE)->where('ayuda_id', $ayuda->id)->exists();
        if ($hasList && $data['unit'] !== $ayuda->unit) {
            return back()->withInput()->withErrors(['unit' => 'The list was already made per ' . strtolower(substr($ayuda->unitLabel(), 4)) . '. Clear the list first to change who receives.']);
        }
        // Stock already moved for claims made, so what is given can't change after the first claim.
        $ayuda->load('items');
        $goodsChanged = $data['aid_type'] !== $ayuda->aid_type
            || (float) $data['amount'] !== (float) $ayuda->amount
            || collect($items)->map(fn ($i) => $i['item_id'] . 'x' . $i['quantity'])->implode(',') !== $ayuda->items->map(fn ($i) => $i->item_id . 'x' . $i->quantity)->implode(',');
        if ($goodsChanged && $this->claimedCount($ayuda)) {
            return back()->withInput()->withErrors(['aid_type' => 'People have already claimed, so what is given (cash and goods) can’t be changed. Close this ayuda and create a new one instead.']);
        }
        $rulesChanged = $data['rules'] != ($ayuda->rules ?? []);
        DB::transaction(function () use ($ayuda, $data, $items) {
            $ayuda->update($data + ['updated_by' => auth()->id()]);
            $this->saveItems($ayuda, $items);
        });
        ActivityLog::record('updated', 'ayuda', $ayuda->id, "Updated ayuda \"{$ayuda->name}\"");

        return redirect()->route('ayuda.show', $ayuda)->with('success', 'Changes saved.'
            . ($rulesChanged && $hasList ? ' The rules changed: click “Update list” to apply them.' : ''));
    }

    public function destroy(Ayuda $ayuda)
    {
        if ($claimed = $this->claimedCount($ayuda)) {
            return back()->with('error', "{$claimed} already claimed. An ayuda with claims can’t be deleted; close it instead.");
        }
        $ayuda->delete();
        ActivityLog::record('deleted', 'ayuda', $ayuda->id, "Deleted ayuda \"{$ayuda->name}\"");
        return redirect()->route('ayuda.index')->with('success', 'Ayuda deleted.');
    }

    /** Live count while setting the rules (JSON). */
    public function preview(Request $request)
    {
        $unit  = in_array($request->unit, array_keys(Ayuda::UNITS), true) ? $request->unit : 'citizen';
        $units = AyudaRules::units($unit, AyudaRules::normalize((array) $request->input('rules', [])));
        $names = Address::withoutGlobalScope(ZoneAccess::SCOPE)->pluck('description', 'id');
        $zones = AyudaRules::perZone($units)->map(fn ($n, $z) => ['zone' => $names[$z] ?? 'No zone', 'n' => $n])
            ->sortBy('zone')->values();
        $noun = (new Ayuda(['unit' => $unit]))->unitCount($units->count());

        return response()->json(['total' => $units->count(), 'label' => $noun, 'zones' => $zones]);
    }

    /** Make or update the list from the rules. */
    public function generate(Ayuda $ayuda)
    {
        abort_if($ayuda->status === 'closed', 403);
        $res = $this->syncList($ayuda);
        ActivityLog::record('updated', 'ayuda', $ayuda->id, "Updated the list of ayuda \"{$ayuda->name}\": {$res['added']} added, {$res['removed']} removed");

        return back()->with('success', "List updated: {$res['added']} added, {$res['removed']} removed (people who no longer qualify and have not claimed). "
            . 'Claimed and hand-added entries are kept.');
    }

    /** Remove every unclaimed entry (e.g. before changing who receives). */
    public function clearList(Ayuda $ayuda)
    {
        abort_if($ayuda->status === 'closed', 403);
        $n = AyudaRecipient::withoutGlobalScope(ZoneAccess::SCOPE)->where('ayuda_id', $ayuda->id)->whereNull('claimed_at')->delete();
        ActivityLog::record('updated', 'ayuda', $ayuda->id, "Cleared {$n} unclaimed entries from ayuda \"{$ayuda->name}\"");
        return back()->with('success', "{$n} unclaimed entries removed.");
    }

    /** Draft → Distributing → Closed (and back). */
    public function status(Request $request, Ayuda $ayuda)
    {
        $request->validate(['status' => ['required', Rule::in(array_keys(Ayuda::STATUSES))]]);
        if ($request->status === 'open' && !AyudaRecipient::withoutGlobalScope(ZoneAccess::SCOPE)->where('ayuda_id', $ayuda->id)->exists()) {
            return back()->with('error', 'The list is empty. Update the list or add recipients first.');
        }
        $from = $ayuda->statusLabel();
        $ayuda->update(['status' => $request->status, 'updated_by' => auth()->id()]);
        ActivityLog::record('updated', 'ayuda', $ayuda->id, "Ayuda \"{$ayuda->name}\": {$from} → {$ayuda->statusLabel()}");

        return back()->with('success', match ($request->status) {
            'open'   => 'Distribution started. Open “Release / scan” to give out the ayuda.',
            'closed' => 'Ayuda closed.',
            default  => 'Moved back to draft.',
        });
    }

    /** Add someone by hand (their family / household for a group ayuda). */
    public function addRecipient(Request $request, Ayuda $ayuda)
    {
        abort_if($ayuda->status === 'closed', 403);
        $request->validate(['citizen_id' => ['required', 'integer'], 'remarks' => ['nullable', 'string', 'max:500']]);
        $citizen = Citizen::findOrFail($request->citizen_id);
        $unit = AyudaRules::unitOf($ayuda, $citizen);
        if (!$unit) {
            return back()->with('error', "{$citizen->full_name} is not in a " . ($ayuda->unit === 'family' ? 'family' : 'household') . ', so they can’t be added to a ' . strtolower($ayuda->unitLabel()) . ' ayuda.');
        }
        $exists = AyudaRecipient::withoutGlobalScope(ZoneAccess::SCOPE)->where('ayuda_id', $ayuda->id)->where('unit_key', $unit['key'])->exists();
        if ($exists) {
            return back()->with('error', "{$citizen->full_name}" . ($ayuda->isGroup() ? '’s ' . $ayuda->unit : '') . ' is already on the list.');
        }
        $r = $ayuda->recipients()->create([
            'unit_key' => $unit['key'], 'citizen_id' => $unit['citizen_id'], 'family_id' => $unit['family_id'],
            'household_id' => $unit['household_id'], 'zone_id' => $unit['zone_id'],
            'qualified_by' => 'Added by hand' . ($request->remarks ? ': ' . $request->remarks : ''), 'added_manually' => true,
        ]);
        ActivityLog::record('updated', 'ayuda', $ayuda->id, "Added {$r->receiverName()} to ayuda \"{$ayuda->name}\" by hand");

        return back()->with('success', "{$r->receiverName()} added to the list.");
    }

    public function removeRecipient(Ayuda $ayuda, AyudaRecipient $recipient)
    {
        abort_unless($recipient->ayuda_id === $ayuda->id, 404);
        if ($recipient->isClaimed()) {
            return back()->with('error', 'Already claimed. Undo the claim first.');
        }
        $name = $recipient->receiverName();
        $recipient->delete();
        ActivityLog::record('updated', 'ayuda', $ayuda->id, "Removed {$name} from ayuda \"{$ayuda->name}\"");
        return back()->with('success', "{$name} removed from the list.");
    }

    // ── Distribution ───────────────────────────────────────────────────────

    /** The release screen: scan the Barangay ID or search a name. */
    public function claimScreen(Ayuda $ayuda)
    {
        $ayuda->load('items.item');
        $recent = $ayuda->recipients()->with(['citizen', 'claimedBy', 'releaser'])->whereNotNull('claimed_at')
            ->orderByDesc('claimed_at')->limit(15)->get();
        $counts = [
            'total'   => $ayuda->recipients()->count(),
            'claimed' => $ayuda->recipients()->whereNotNull('claimed_at')->count(),
        ];
        return view('ayuda.claim', compact('ayuda', 'recent', 'counts'));
    }

    /**
     * Find people by scanned code or name, with their state for this ayuda (JSON):
     * ready | claimed | not_listed | head_only | no_unit.
     */
    public function lookup(Request $request, Ayuda $ayuda)
    {
        $term = trim((string) $request->q);
        if (mb_strlen($term) < 2) return response()->json([]);

        // A claim stub: release goes to that entry, whoever brings it.
        if (AyudaRecipient::looksLikeStub($term)) {
            return response()->json([$this->stubState($ayuda, AyudaRecipient::normalizeStub($term))]);
        }

        $exact = Citizen::with('addressZone')->where('qrcode', $term)->first();
        $people = $exact ? collect([$exact]) : Citizen::with('addressZone')->searchName($term)->orderBy('lname')->orderBy('fname')->limit(8)->get();

        return response()->json($people->map(fn ($c) => $this->stateFor($ayuda, $c) + ['scanned' => (bool) $exact])->values());
    }

    /** Mark a recipient as claimed. `citizen_id` = who actually received it. */
    public function claim(Request $request, Ayuda $ayuda, AyudaRecipient $recipient)
    {
        abort_unless($recipient->ayuda_id === $ayuda->id, 404);
        $request->validate(['citizen_id' => ['required_without:stub', 'nullable', 'integer'], 'stub' => ['nullable', 'string', 'max:20'],
            'remarks' => ['nullable', 'string', 'max:500']]);
        $fail = fn (string $m) => $request->expectsJson() ? response()->json(['ok' => false, 'message' => $m], 422) : back()->with('error', $m);

        if ($ayuda->status !== 'open') return $fail('Start the distribution first.');
        $withStub = filled($request->stub);
        if ($withStub) {
            // The stub is the proof: it must be this entry's code. The receiver is recorded.
            if (AyudaRecipient::normalizeStub($request->stub) !== $recipient->stub_code) return $fail('This stub is not for this entry.');
            $state = $this->stateFor($ayuda, null, $recipient);
            $citizen = $recipient->citizen;
        } else {
            $citizen = Citizen::find($request->citizen_id);
            if (!$citizen) return $fail('Citizen not found.');
            $state = $this->stateFor($ayuda, $citizen);
        }
        if (!$citizen) return $fail('The receiver’s citizen record was not found.');
        if (($state['recipient']['id'] ?? null) !== $recipient->id || $state['state'] !== 'ready') {
            return $fail($state['message']);
        }

        // Only one claim per unit, even with two staff scanning at once; goods come out of stock
        // in the same step, so a claim and its stock deduction happen together or not at all.
        try {
            DB::transaction(function () use ($ayuda, $recipient, $citizen, $request, $withStub) {
                $done = AyudaRecipient::withoutGlobalScope(ZoneAccess::SCOPE)->whereKey($recipient->id)->whereNull('claimed_at')->update([
                    'claimed_at' => now(), 'claimed_by_citizen_id' => $citizen->id, 'claimed_with_stub' => $withStub, 'released_by' => auth()->id(),
                    'remarks' => $request->remarks ?: $recipient->remarks, 'updated_at' => now(),
                ]);
                if (!$done) throw new \RuntimeException('Already claimed.');
                $this->moveStock($ayuda, $recipient, -1, $citizen->full_name);
            });
        } catch (\RuntimeException $e) {
            return $fail($e->getMessage());
        }

        $recipient->refresh();
        ActivityLog::record('released', 'ayuda', $ayuda->id, "Released ayuda \"{$ayuda->name}\" to {$recipient->receiverName()}"
            . ($citizen->id !== $recipient->citizen_id ? " (received by {$citizen->full_name})" : '') . ($withStub ? ' with claim stub ' . $recipient->stub_code : ''),
            ['recipient_id' => $recipient->id, 'citizen_id' => $citizen->id, 'stub' => $withStub]);

        $msg = $withStub ? "Released to {$recipient->receiverName()} (claim stub)." : "Released to {$citizen->full_name}.";
        return $request->expectsJson() ? response()->json(['ok' => true, 'message' => $msg]) : back()->with('success', $msg);
    }

    public function unclaim(Ayuda $ayuda, AyudaRecipient $recipient)
    {
        abort_unless($recipient->ayuda_id === $ayuda->id, 404);
        abort_if($ayuda->status === 'closed', 403);
        if (!$recipient->isClaimed()) return back();
        DB::transaction(function () use ($ayuda, $recipient) {
            $recipient->update(['claimed_at' => null, 'claimed_by_citizen_id' => null, 'claimed_with_stub' => false, 'released_by' => null]);
            $this->moveStock($ayuda, $recipient, 1, $recipient->receiverName());
        });
        ActivityLog::record('updated', 'ayuda', $ayuda->id, "Undid the claim of {$recipient->receiverName()} on ayuda \"{$ayuda->name}\"");
        return back()->with('success', "Claim of {$recipient->receiverName()} undone.");
    }

    /** Printable list with a signature column (all or one zone; all, claimed or not yet claimed). */
    public function print(Request $request, Ayuda $ayuda)
    {
        $recipients = $ayuda->recipients()->with(['citizen', 'claimedBy', 'zone'])
            ->when($request->zone, fn ($q, $z) => $q->where('zone_id', $z))
            ->when($request->claimed === 'yes', fn ($q) => $q->whereNotNull('claimed_at'))
            ->when($request->claimed === 'no', fn ($q) => $q->whereNull('claimed_at'))
            ->get()
            ->sortBy(fn ($r) => mb_strtolower(($r->zone?->description ?? 'zzz') . ' ' . ($r->citizen?->lname ?? '') . ' ' . ($r->citizen?->fname ?? '')))
            ->values();
        $zone = $request->zone ? Address::find($request->zone)?->description : null;
        $settings = \App\Models\Setting::instance();

        return view('ayuda.print', compact('ayuda', 'recipients', 'zone', 'settings'));
    }

    /**
     * Claim stubs to cut out and hand to recipients before distribution day: one per
     * entry with its QR code. Not yet claimed only; one zone or one entry (reprint).
     */
    public function stubs(Request $request, Ayuda $ayuda)
    {
        $recipients = $ayuda->recipients()->with(['citizen', 'zone'])
            ->whereNull('claimed_at')
            ->when($request->zone, fn ($q, $z) => $q->where('zone_id', $z))
            ->when($request->recipient, fn ($q, $id) => $q->whereKey($id))
            ->get()
            ->sortBy(fn ($r) => mb_strtolower(($r->zone?->description ?? 'zzz') . ' ' . ($r->citizen?->lname ?? '') . ' ' . ($r->citizen?->fname ?? '')))
            ->values();
        $ayuda->load('items');
        $zone = $request->zone ? Address::find($request->zone)?->description : null;
        $settings = \App\Models\Setting::instance();

        ActivityLog::record('printed', 'ayuda', $ayuda->id, 'Printed ' . $recipients->count() . " claim stub(s) for ayuda \"{$ayuda->name}\""
            . ($zone ? " ({$zone})" : '') . ($request->recipient && $recipients->first() ? ' — ' . $recipients->first()->receiverName() : ''));

        return view('ayuda.stubs', compact('ayuda', 'recipients', 'zone', 'settings'));
    }

    /** Citizen search for "Add by hand" (JSON). */
    public function citizens(Request $request, Ayuda $ayuda)
    {
        $term = trim((string) $request->q);
        if (mb_strlen($term) < 2) return response()->json([]);
        $people = Citizen::with('addressZone')->searchName($term)->orderBy('lname')->orderBy('fname')->limit(8)->get();
        return response()->json($people->map(fn ($c) => $this->stateFor($ayuda, $c))->values());
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    /** The release-screen card for a scanned claim stub. */
    private function stubState(Ayuda $ayuda, string $code): array
    {
        $r = AyudaRecipient::withoutGlobalScope(ZoneAccess::SCOPE)->with(['citizen.addressZone', 'claimedBy', 'releaser', 'ayuda'])
            ->where('stub_code', $code)->first();
        $unknown = fn (string $msg) => [
            'citizen' => ['id' => null, 'name' => 'Claim stub ' . $code, 'age' => null, 'zone' => null, 'photo' => null, 'qrcode' => ''],
            'recipient' => null, 'state' => 'bad_stub', 'message' => $msg, 'scanned' => true, 'stub' => $code,
        ];
        if (!$r) return $unknown('This stub is not on any ayuda list. It may be fake or the entry was removed.');
        if ($r->ayuda_id !== $ayuda->id) {
            return $unknown('This stub is for another ayuda: “' . ($r->ayuda?->name ?? 'deleted') . '”. ' . ($r->citizen ? 'It belongs to ' . $r->receiverName() . '.' : ''));
        }
        return $this->stateFor($ayuda, null, $r) + ['scanned' => true, 'stub' => $code];
    }

    /**
     * A citizen's state for this ayuda, for the release screen. With $via (a scanned
     * claim stub) the entry is known already and whoever holds the stub may claim.
     */
    private function stateFor(Ayuda $ayuda, ?Citizen $c, ?AyudaRecipient $via = null): array
    {
        if ($via) {
            $via->loadMissing(['citizen.addressZone', 'claimedBy', 'releaser']);
            $c = $via->citizen;
        }
        $base = [
            'citizen' => $c
                ? ['id' => $c->id, 'name' => $c->full_name, 'age' => $c->age, 'zone' => $c->addressZone?->description, 'photo' => $c->profile_url, 'qrcode' => $c->qrcode ?? '']
                : ['id' => null, 'name' => $via?->receiverName() ?? 'Unknown', 'age' => null, 'zone' => null, 'photo' => null, 'qrcode' => ''],
            'recipient' => null,
        ];
        if ($via) {
            $r = $via;
        } else {
            $unit = AyudaRules::unitOf($ayuda, $c);
            if (!$unit) {
                return $base + ['state' => 'no_unit', 'message' => "{$c->full_name} is not in a " . ($ayuda->unit === 'family' ? 'family' : 'household') . ' record, so they are not on this list.'];
            }
            $r = AyudaRecipient::withoutGlobalScope(ZoneAccess::SCOPE)->with(['citizen', 'claimedBy', 'releaser'])
                ->where('ayuda_id', $ayuda->id)->where('unit_key', $unit['key'])->first();
            if (!$r) {
                return $base + ['state' => 'not_listed', 'message' => $ayuda->isGroup()
                    ? "{$c->full_name}’s {$ayuda->unit} is not on the list."
                    : "{$c->full_name} is not on the list."];
            }
        }
        $base['recipient'] = [
            'id' => $r->id, 'receiver' => $r->receiverName(), 'code' => $r->unitCode(), 'qualified_by' => $r->qualified_by,
            'claimed_at' => $r->claimed_at?->format('M d, Y g:i A'), 'claimed_by' => $r->claimedBy?->full_name,
            'released_by' => $r->releaser?->name, 'is_receiver' => $c && $r->citizen_id === $c->id, 'stub' => $r->stub_code,
        ];
        if ($r->isClaimed()) {
            return $base + ['state' => 'claimed', 'message' => 'Already claimed on ' . $r->claimed_at->format('M d, Y g:i A')
                . ($r->claimedBy ? ' by ' . $r->claimedBy->full_name : '') . '.'];
        }
        if (!$via && $ayuda->isGroup() && $ayuda->claim_by === 'head' && $r->citizen_id !== $c->id) {
            return $base + ['state' => 'head_only', 'message' => "Only the head, {$r->receiverName()}, can claim for this {$ayuda->unit}."];
        }
        if ($ayuda->status !== 'open') {
            return $base + ['state' => 'not_open', 'message' => 'On the list, but the distribution has not started.'];
        }
        if ($short = $this->shortItem($ayuda)) {
            return $base + ['state' => 'no_stock', 'message' => $short];
        }
        if ($via) {
            return $base + ['state' => 'ready', 'message' => 'Valid claim stub' . ($ayuda->isGroup() ? " for the {$ayuda->unit} of {$r->receiverName()}" : '')
                . '. Not yet claimed. Keep the stub after releasing.'];
        }
        return $base + ['state' => 'ready', 'message' => $ayuda->isGroup() && $r->citizen_id !== $c->id
            ? "Claiming for the {$ayuda->unit} of {$r->receiverName()}." : 'On the list. Not yet claimed.'];
    }

    /** Recipients and claims per zone (only zones with recipients). */
    private function perZone(Ayuda $ayuda)
    {
        $rows = $ayuda->recipients()
            ->selectRaw('zone_id, COUNT(*) as total, SUM(claimed_at IS NOT NULL) as claimed')
            ->groupBy('zone_id')->get();
        $names = Address::withoutGlobalScope(ZoneAccess::SCOPE)->pluck('description', 'id');
        $amount = (float) ($ayuda->amount ?? 0);
        return $rows->map(fn ($r) => [
            'id' => $r->zone_id, 'name' => $names[$r->zone_id] ?? 'No zone',
            'total' => (int) $r->total, 'claimed' => (int) $r->claimed, 'left' => (int) $r->total - (int) $r->claimed,
            'amount' => (int) $r->claimed * $amount,
        ])->sortBy('name')->values();
    }

    /** Add new qualifiers; remove unclaimed, non-manual entries that no longer qualify; refresh the rest. */
    private function syncList(Ayuda $ayuda): array
    {
        $units = AyudaRules::units($ayuda->unit, $ayuda->rules ?? []);
        $existing = AyudaRecipient::withoutGlobalScope(ZoneAccess::SCOPE)->where('ayuda_id', $ayuda->id)->get()->keyBy('unit_key');
        $added = $removed = 0;

        DB::transaction(function () use ($ayuda, $units, $existing, &$added, &$removed) {
            foreach ($units as $key => $u) {
                $row = $existing[$key] ?? null;
                if (!$row) {
                    $ayuda->recipients()->create($u + ['unit_key' => $key]);
                    $added++;
                } elseif (!$row->claimed_at && !$row->added_manually) {
                    $row->update(['citizen_id' => $u['citizen_id'], 'zone_id' => $u['zone_id'], 'qualified_by' => $u['qualified_by']]);
                }
            }
            foreach ($existing as $key => $row) {
                if (!isset($units[$key]) && !$row->claimed_at && !$row->added_manually) {
                    $row->delete();
                    $removed++;
                }
            }
            $ayuda->update(['list_generated_at' => now()]);
        });

        return ['added' => $added, 'removed' => $removed];
    }

    /** "Not enough Rice…" when one recipient's goods are no longer in stock, else null. */
    private function shortItem(Ayuda $ayuda): ?string
    {
        if (!$ayuda->givesGoods()) return null;
        foreach ($ayuda->items()->with('item')->get() as $l) {
            $left = (int) ($l->item?->stock ?? 0);
            if ($left < $l->quantity) {
                return "Out of stock: {$l->name} has {$left}" . ($l->unit ? " {$l->unit}" : '') . " left, {$l->quantity} needed per recipient. Add stock in Inventory first.";
            }
        }
        return null;
    }

    private function claimedCount(Ayuda $ayuda): int
    {
        return AyudaRecipient::withoutGlobalScope(ZoneAccess::SCOPE)->where('ayuda_id', $ayuda->id)->whereNotNull('claimed_at')->count();
    }

    /**
     * Take one recipient's goods out of stock ($dir = -1, on claim) or put them back
     * ($dir = 1, claim undone), with a line in each item's stock history.
     * Must run inside a transaction. Throws RuntimeException when stock is short.
     */
    private function moveStock(Ayuda $ayuda, AyudaRecipient $recipient, int $dir, string $who): void
    {
        if (!$ayuda->givesGoods()) return;
        $lines = $ayuda->items()->get();
        if ($lines->isEmpty()) return;
        $items = InventoryItem::whereIn('id', $lines->pluck('item_id'))->lockForUpdate()->get()->keyBy('id');

        if ($dir < 0) {
            foreach ($lines as $l) {
                $item = $items[$l->item_id] ?? null;
                if (!$item) throw new \RuntimeException("{$l->name} is no longer in Inventory.");
                if ($item->stock < $l->quantity) {
                    throw new \RuntimeException("Not enough {$item->name}: only {$item->stock}" . ($item->unit ? " {$item->unit}" : '') . " left, {$l->quantity} needed. Add stock in Inventory first.");
                }
            }
        }
        foreach ($lines as $l) {
            $item = $items[$l->item_id] ?? null;
            if (!$item) continue;   // item deleted since: nothing to put back
            $before = $item->stock;
            $item->increment('stock', $dir * $l->quantity);
            InventoryStockIn::create([
                'item_id'         => $item->id,
                'type'            => $dir < 0 ? 'release' : 'adjustment',
                'quantity'        => $dir * $l->quantity,
                'quantity_before' => $before,
                'source'          => ($dir < 0 ? 'Ayuda — ' : 'Ayuda claim undone — ') . $ayuda->name,
                'reference'       => "Ayuda #{$ayuda->id} / Recipient #{$recipient->id}",
                'notes'           => $dir < 0 ? "Received by {$who}" : "Returned to stock: claim of {$who} undone",
                'created_by'      => auth()->id(),
            ]);
        }
    }

    /** Per item: each gets, given so far, still needed for those not yet claimed, in stock now. */
    private function stockSummary(Ayuda $ayuda, array $totals)
    {
        if (!$ayuda->givesGoods()) return collect();
        return $ayuda->items()->with('item')->get()->map(fn ($l) => [
            'name'     => $l->name, 'unit' => $l->unit, 'each' => $l->quantity,
            'given'    => $totals['claimed'] * $l->quantity,
            'needed'   => $totals['left'] * $l->quantity,
            'in_stock' => $l->item?->stock,
            'item_id'  => $l->item_id,
        ]);
    }

    /** Replace the ayuda's goods with these rows ([item_id, quantity] …). */
    private function saveItems(Ayuda $ayuda, array $rows): void
    {
        $ayuda->items()->delete();
        $names = InventoryItem::whereIn('id', array_column($rows, 'item_id'))->get(['id', 'name', 'unit'])->keyBy('id');
        foreach ($rows as $i => $r) {
            $item = $names[$r['item_id']];
            $ayuda->items()->create(['item_id' => $item->id, 'quantity' => $r['quantity'], 'name' => $item->name, 'unit' => $item->unit, 'sort_order' => $i]);
        }
    }

    private function formData(Ayuda $ayuda): array
    {
        if ($ayuda->exists) $ayuda->load('items');
        return [
            'inventory' => InventoryItem::with('category:id,name')->where('is_active', true)
                ->orderBy('name')->get(['id', 'name', 'unit', 'stock', 'category_id']),
            'hasClaims' => $ayuda->exists && $this->claimedCount($ayuda) > 0,
            'ayuda' => $ayuda,
            'zones' => Address::withoutGlobalScope(ZoneAccess::SCOPE)->where('is_active', true)->orderBy('description')->get(['id', 'description']),
            'tags'  => Tag::orderBy('name')->get(['id', 'name', 'color']),
            'hasList' => $ayuda->exists && AyudaRecipient::withoutGlobalScope(ZoneAccess::SCOPE)->where('ayuda_id', $ayuda->id)->exists(),
        ];
    }

    private function validated(Request $request): array
    {
        $request->validate([
            'name'              => ['required', 'string', 'max:255'],
            'description'       => ['nullable', 'string', 'max:5000'],
            'distribution_date' => ['nullable', 'date'],
            'amount'            => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'goods'             => ['nullable', 'string', 'max:500'],
            'unit'              => ['required', Rule::in(array_keys(Ayuda::UNITS))],
            'claim_by'          => ['nullable', Rule::in(array_keys(Ayuda::CLAIM_BY))],
            'rules'             => ['nullable', 'array'],
            'rules.age_min'     => ['nullable', 'integer', 'min:0', 'max:130'],
            'rules.age_max'     => ['nullable', 'integer', 'min:0', 'max:130'],
        ], [], ['rules.age_min' => 'lowest age', 'rules.age_max' => 'highest age']);

        $min = $request->input('rules.age_min'); $max = $request->input('rules.age_max');
        if ($min !== null && $max !== null && (int) $max < (int) $min) {
            throw \Illuminate\Validation\ValidationException::withMessages(['rules.age_max' => 'The highest age can’t be lower than the lowest age.']);
        }

        $type = in_array($request->aid_type, array_keys(Ayuda::AID_TYPES), true) ? $request->aid_type : null;
        if (!$type) {
            throw \Illuminate\Validation\ValidationException::withMessages(['aid_type' => 'Choose what is given: cash, goods, or both.']);
        }
        $cash = in_array($type, ['cash', 'both'], true);
        if ($cash && (float) $request->amount <= 0) {
            throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'Enter the cash amount each recipient gets.']);
        }

        // Goods: Inventory items with a quantity each; the same item twice is merged.
        $items = [];
        if (in_array($type, ['goods', 'both'], true)) {
            foreach ((array) $request->input('items', []) as $r) {
                $id = (int) ($r['item_id'] ?? 0); $qty = (int) ($r['quantity'] ?? 0);
                if (!$id && !$qty) continue;
                if (!$id || $qty < 1) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['items' => 'Each goods row needs an item and a quantity of at least 1.']);
                }
                $items[$id] = ['item_id' => $id, 'quantity' => ($items[$id]['quantity'] ?? 0) + $qty];
            }
            if (!$items) {
                throw \Illuminate\Validation\ValidationException::withMessages(['items' => 'Add at least one item from Inventory. Register it in Inventory → Items first if it is not there.']);
            }
            $found = InventoryItem::whereIn('id', array_keys($items))->where('is_active', true)->count();
            if ($found !== count($items)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['items' => 'One of the items is no longer active in Inventory. Pick it again.']);
            }
        }

        $data = [
            'name'              => trim($request->name),
            'description'       => trim((string) $request->description) ?: null,
            'distribution_date' => $request->distribution_date ?: null,
            'aid_type'          => $type,
            'amount'            => $cash ? $request->amount : null,
            'goods'             => null,
            'unit'              => $request->unit,
            'claim_by'          => $request->unit === 'citizen' ? 'any' : ($request->claim_by ?: 'any'),
            'rules'             => AyudaRules::normalize((array) $request->input('rules', [])),
        ];
        return [$data, array_values($items)];
    }
}
