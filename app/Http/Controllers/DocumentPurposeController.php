<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\DocumentPurpose;
use App\Models\DocumentRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Documents → Document Types → Purposes: the list staff pick from in
 * "Purpose" on New Request and at the kiosk. Not in the side navigation —
 * opened from the Document Types page.
 */
class DocumentPurposeController extends Controller
{
    public function index(Request $request)
    {
        $purposes = DocumentPurpose::ordered()->get();
        $manual   = DocumentPurpose::manualOrder();

        // How many requests used each purpose (matched by name, any capitals).
        $used = DocumentRequest::whereNotNull('purpose')->where('purpose', '!=', '')
            ->select(DB::raw('LOWER(purpose) AS p'), DB::raw('COUNT(*) AS c'))
            ->groupBy('p')->pluck('c', 'p');

        foreach ($purposes as $p) {
            $p->used = (int) ($used[mb_strtolower($p->name)] ?? 0);
        }

        return view('documents.purposes.index', compact('purposes', 'manual'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', $this->uniqueName()],
        ], $this->messages());

        $purpose = DocumentPurpose::create([
            'name'       => trim(preg_replace('/\s+/', ' ', $data['name'])),
            'is_active'  => true,
            'sort_order' => (int) DocumentPurpose::max('sort_order') + 1,
        ]);

        ActivityLog::record('created', 'document_purpose', $purpose->id, "Document purpose \"{$purpose->name}\" added");

        return back()->with('success', "Purpose \"{$purpose->name}\" added.");
    }

    public function update(Request $request, DocumentPurpose $purpose)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', $this->uniqueName($purpose->id)],
        ], $this->messages());

        $old = $purpose->name;
        $new = trim(preg_replace('/\s+/', ' ', $data['name']));
        if ($old === $new) {
            return back();
        }

        $changed = 0;
        DB::transaction(function () use ($purpose, $old, $new, $request, &$changed) {
            $purpose->update(['name' => $new]);
            // Optional: fix the same spelling on past requests (e.g. a typo).
            if ($request->boolean('update_requests')) {
                $changed = DocumentRequest::whereRaw('LOWER(purpose) = ?', [mb_strtolower($old)])->update(['purpose' => $new]);
            }
        });

        ActivityLog::record('updated', 'document_purpose', $purpose->id,
            "Document purpose renamed from \"{$old}\" to \"{$new}\"" . ($changed ? " ({$changed} past requests changed too)" : ''),
            ['changed' => ['name' => ['from' => $old, 'to' => $new]], 'requests_changed' => $changed]
        );

        return back()->with('success', "Purpose renamed to \"{$new}\"" . ($changed ? " and {$changed} past " . \Str::plural('request', $changed) . ' updated' : '') . '.');
    }

    /** Show / hide in the Purpose list without deleting it. */
    public function toggle(DocumentPurpose $purpose)
    {
        $purpose->update(['is_active' => !$purpose->is_active]);

        ActivityLog::record('updated', 'document_purpose', $purpose->id,
            "Document purpose \"{$purpose->name}\" " . ($purpose->is_active ? 'shown again' : 'hidden') . ' in the Purpose list');

        return back()->with('success', "\"{$purpose->name}\" is now " . ($purpose->is_active ? 'shown' : 'hidden') . ' in the Purpose list.');
    }

    /** A–Z or manual order. Switching to manual starts from the A–Z order. */
    public function sortMode(Request $request)
    {
        $mode = $request->input('mode') === 'manual' ? 'manual' : 'az';
        $settings = \App\Models\Setting::instance();
        if ($settings->purpose_sort === $mode) {
            return back();
        }

        DB::transaction(function () use ($settings, $mode) {
            if ($mode === 'manual') {
                foreach (DocumentPurpose::orderBy('name')->get()->values() as $n => $p) {
                    $p->update(['sort_order' => $n + 1]);
                }
            }
            $settings->update(['purpose_sort' => $mode]);
        });

        ActivityLog::record('updated', 'settings', 1, 'Purpose list order set to ' . ($mode === 'manual' ? 'manual (drag and drop)' : 'A–Z'));

        return back()->with('success', $mode === 'manual'
            ? 'Manual order is on. Drag the rows to arrange the Purpose list.'
            : 'The Purpose list is now sorted A–Z.');
    }

    /** Save the drag-and-drop order (ids, top to bottom). */
    public function reorder(Request $request)
    {
        $data = $request->validate([
            'ids'   => 'required|array',
            'ids.*' => 'integer',
        ]);

        DB::transaction(function () use ($data) {
            $n = 0;
            foreach ($data['ids'] as $id) {
                DocumentPurpose::whereKey($id)->update(['sort_order' => ++$n]);
            }
            // Any not sent (e.g. added meanwhile) go after.
            DocumentPurpose::whereNotIn('id', $data['ids'])->orderBy('sort_order')->orderBy('name')->get()
                ->each(fn ($p) => $p->update(['sort_order' => ++$n]));
        });

        return response()->json(['ok' => true]);
    }

    public function destroy(DocumentPurpose $purpose)
    {
        $used = DocumentRequest::whereRaw('LOWER(purpose) = ?', [mb_strtolower($purpose->name)])->count();
        if ($used) {
            return back()->with('error', "\"{$purpose->name}\" is used on {$used} " . \Str::plural('request', $used)
                . '. Hide it instead, so past requests keep their purpose.');
        }

        $name = $purpose->name;
        $purpose->delete();

        ActivityLog::record('deleted', 'document_purpose', null, "Document purpose \"{$name}\" deleted");

        return back()->with('success', "Purpose \"{$name}\" deleted.");
    }

    private function uniqueName(?int $exceptId = null): \Closure
    {
        return function ($attr, $value, $fail) use ($exceptId) {
            $value = trim(preg_replace('/\s+/', ' ', (string) $value));
            $dup = DocumentPurpose::whereRaw('LOWER(name) = ?', [mb_strtolower($value)])
                ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
                ->exists();
            if ($dup) {
                $fail("\"{$value}\" is already in the list.");
            }
        };
    }

    private function messages(): array
    {
        return ['name.required' => 'Type the purpose.'];
    }
}
