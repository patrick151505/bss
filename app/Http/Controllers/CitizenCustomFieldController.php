<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CitizenCustomField;
use App\Support\CitizenCustomFields;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Settings → Citizen Fields → Additional fields: fields the barangay adds to the
 * citizen forms. Each field's key is its placeholder on documents and Barangay IDs.
 */
class CitizenCustomFieldController extends Controller
{
    public function store(Request $request)
    {
        $data = $this->validated($request);
        $key = $data['key'] ?: Str::slug($data['label'], '_');
        $key = trim(preg_replace('/[^a-z0-9_]+/', '_', strtolower($key)), '_');
        if (! preg_match('/^[a-z][a-z0-9_]{1,39}$/', $key)) {
            throw ValidationException::withMessages(['key' => 'The tag must start with a letter and use only small letters, numbers and _ (2 to 40 characters).'])->errorBag('customField');
        }
        if (CitizenCustomFields::keyTaken($key)) {
            throw ValidationException::withMessages(['key' => "The tag {$key} is already used. Choose another one."])->errorBag('customField');
        }

        $field = CitizenCustomField::create(array_merge($data, [
            'key'        => $key,
            'sort_order' => (int) CitizenCustomField::max('sort_order') + 1,
        ]));
        CitizenCustomFields::flush();

        ActivityLog::record('created', 'settings', 1, "Citizen field added: {$field->label} ({{ {$key} }})", ['field' => $this->summary($field)]);

        return redirect()->route('settings.citizen-fields')->with('success', "Field \"{$field->label}\" added. Use {{ {$key} }} on documents and IDs.");
    }

    public function update(Request $request, CitizenCustomField $field)
    {
        $data = $this->validated($request, $field);
        $before = $this->summary($field);
        $field->update($data);
        CitizenCustomFields::flush();

        $after = $this->summary($field->refresh());
        $changed = [];
        foreach ($after as $k => $v) {
            if (($before[$k] ?? null) !== $v) $changed[$k] = ['from' => $before[$k] ?: '—', 'to' => $v ?: '—'];
        }
        if ($changed) {
            ActivityLog::record('updated', 'settings', 1, "Citizen field updated: {$field->label}", ['changed' => $changed]);
        }

        return redirect()->route('settings.citizen-fields')->with('success', "Field \"{$field->label}\" saved.");
    }

    /** Removes the field and every citizen's answer to it. */
    public function destroy(CitizenCustomField $field)
    {
        $used = $this->usage()[$field->key] ?? 0;
        DB::table('eb_citizen')->whereNotNull('custom_fields')
            ->update(['custom_fields' => DB::raw("JSON_REMOVE(custom_fields, '$.\"{$field->key}\"')")]);
        $field->delete();
        CitizenCustomFields::flush();

        ActivityLog::record('deleted', 'settings', 1, "Citizen field deleted: {$field->label} ({{ {$field->key} }}), answers removed from {$used} citizen(s)", ['field' => $this->summary($field)]);

        return redirect()->route('settings.citizen-fields')->with('success', "Field \"{$field->label}\" deleted.");
    }

    /** Move a field one place up or down. */
    public function move(Request $request, CitizenCustomField $field)
    {
        $up = $request->input('dir') === 'up';
        $list = CitizenCustomField::ordered()->get()->values();
        $i = $list->search(fn ($f) => $f->id === $field->id);
        $j = $up ? $i - 1 : $i + 1;
        if ($i !== false && isset($list[$j])) {
            $ids = $list->pluck('id')->all();
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $n => $id) {
                CitizenCustomField::whereKey($id)->update(['sort_order' => $n + 1]);
            }
            CitizenCustomFields::flush();
        }
        return redirect()->route('settings.citizen-fields')->withFragment('additional-fields');
    }

    /** How many citizens have an answer, per field key (shown in Settings). */
    public static function usage(): array
    {
        $out = [];
        foreach (CitizenCustomField::pluck('key') as $key) {
            $out[$key] = DB::table('eb_citizen')
                ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(custom_fields, '$.\"{$key}\"')) IS NOT NULL")
                ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(custom_fields, '$.\"{$key}\"')) <> 'null'")
                ->count();
        }
        return $out;
    }

    private function validated(Request $request, ?CitizenCustomField $field = null): array
    {
        $data = $request->validateWithBag('customField', [
            'label'       => 'required|string|max:120',
            'key'         => 'nullable|string|max:40',
            'type'        => 'required|in:' . implode(',', array_keys(CitizenCustomField::TYPES)),
            'options'     => 'nullable|string|max:3000',
            'help'        => 'nullable|string|max:255',
        ], [], ['key' => 'tag', 'help' => 'hint']);

        $options = collect(preg_split('/\r\n|\r|\n/', (string) ($data['options'] ?? '')))
            ->map(fn ($o) => trim($o))->filter()->unique()->values()->all();
        if ($data['type'] === 'select' && count($options) < 2) {
            throw ValidationException::withMessages(['options' => 'A choice list needs at least two choices, one per line.'])->errorBag('customField');
        }

        return [
            'label'       => trim($data['label']),
            'type'        => $data['type'],
            'options'     => $data['type'] === 'select' ? $options : null,
            'help'        => $data['help'] ?? null,
            'is_required' => $request->boolean('is_required'),
            'on_minor'    => $request->boolean('on_minor'),
            'is_active'   => $field ? $request->boolean('is_active') : true,
        ] + ($field ? [] : ['key' => strtolower(trim((string) ($data['key'] ?? '')))]);
    }

    private function summary(CitizenCustomField $f): array
    {
        return [
            'Label'                 => $f->label,
            'Tag'                   => '{{ ' . $f->key . ' }}',
            'Type'                  => $f->typeLabel(),
            'Choices'               => $f->type === 'select' ? implode(', ', $f->options ?? []) : '',
            'Hint'                  => (string) $f->help,
            'Required'              => $f->is_required ? 'Yes' : 'No',
            'On Register Minor form' => $f->on_minor ? 'Yes' : 'No',
            'Shown'                 => $f->is_active ? 'Yes' : 'No',
        ];
    }
}
