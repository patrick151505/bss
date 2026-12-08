<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index()
    {
        $addresses = Address::withCount('citizens')->ordered()->get();
        return view('settings.addresses', compact('addresses'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'description' => 'required|string|max:250|unique:eb_address,description',
            'is_subd'     => 'required|in:0,1,2',
            'type_blk'    => 'nullable|in:number,text',
            'type_lot'    => 'nullable|in:number,text',
            'type_phase'  => 'nullable|in:number,text',
        ]);

        $rules = $this->buildRules($request);

        Address::create([
            'description'    => strtoupper(trim($request->description)),
            'is_subd'        => $request->is_subd,
            'rules_required' => $rules,
            'field_types'    => $this->buildFieldTypes($request),
        ]);

        return back()->with('success', 'Zone/Address added successfully.');
    }

    public function update(Request $request, Address $address)
    {
        $request->validate([
            'description' => 'required|string|max:250|unique:eb_address,description,' . $address->id,
            'is_subd'     => 'required|in:0,1,2',
            'type_blk'    => 'nullable|in:number,text',
            'type_lot'    => 'nullable|in:number,text',
            'type_phase'  => 'nullable|in:number,text',
        ]);

        $rules = $this->buildRules($request);

        $address->update([
            'description'    => strtoupper(trim($request->description)),
            'is_subd'        => $request->is_subd,
            'rules_required' => $rules,
            'field_types'    => $this->buildFieldTypes($request),
        ]);

        return back()->with('success', 'Zone/Address updated.');
    }

    public function toggleActive(Address $address)
    {
        $address->update(['is_active' => !$address->is_active]);
        $status = $address->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "\"{$address->description}\" {$status}.");
    }

    /** Save the drag-and-drop order. Zones not sent (another account's zones) keep their place after. */
    public function reorder(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);

        DB::transaction(function () use ($data) {
            $n = 0;
            foreach ($data['ids'] as $id) {
                Address::withoutGlobalScopes()->whereKey($id)->update(['sort_order' => ++$n]);
            }
            Address::withoutGlobalScopes()->whereNotIn('id', $data['ids'])->ordered()->get(['id'])
                ->each(fn ($a) => Address::withoutGlobalScopes()->whereKey($a->id)->update(['sort_order' => ++$n]));
        });

        return response()->json(['ok' => true]);
    }

    /** Put every zone back in A–Z order (natural: PUROK 2 before PUROK 10). */
    public function sortAz()
    {
        DB::transaction(function () {
            Address::withoutGlobalScopes()->get(['id', 'description'])
                ->sort(fn ($a, $b) => strnatcasecmp($a->description, $b->description))->values()
                ->each(fn ($a, $i) => Address::withoutGlobalScopes()->whereKey($a->id)->update(['sort_order' => $i + 1]));
        });
        ActivityLog::record('updated', 'Address', null, 'Sorted the zones A to Z');

        return back()->with('success', 'Zones sorted A to Z.');
    }

    /** Numbers only or letters too, per subdivision part. Null = all numbers (non-subdivisions too). */
    private function buildFieldTypes(Request $request): ?array
    {
        if ((int) $request->is_subd !== 1) {
            return null;
        }
        $types = [];
        foreach (array_keys(Address::SUB_FIELDS) as $f) {
            $types[$f] = $request->input("type_$f") === 'text' ? 'text' : 'number';
        }
        return in_array('text', $types, true) ? $types : null;
    }

    private function buildRules(Request $request): string
    {
        if ((int) $request->is_subd !== 1) {
            return '';
        }

        $fields = [];
        if ($request->boolean('rule_blk'))   $fields[] = 'blk';
        if ($request->boolean('rule_lot'))   $fields[] = 'lot';
        if ($request->boolean('rule_phase')) $fields[] = 'phase';

        return implode(',', $fields);
    }
}
