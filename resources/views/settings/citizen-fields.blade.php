@extends('layouts.vertical', [
    'title'         => 'Citizen Fields',
    'sub_title'     => 'Settings',
    'sub_title_url' => route('settings.index'),
    'tagline'       => 'Choose which citizen details are required, which must be unique, and add your own fields.',
    'mode'          => $mode ?? '',
    'demo'          => $demo ?? '',
])

@php
    use App\Support\CitizenFieldRules as Rules;
    $canEdit  = auth()->user()->can('settings.edit');
    $required = old('required', $config['required']);
    $unique   = old('unique', $config['unique']);
    $groups   = collect(Rules::FIELDS)->map(fn ($f, $k) => ['name' => $k, 'label' => $f[0], 'group' => $f[1], 'canUnique' => $f[3], 'minor' => $f[4]])->groupBy('group');
@endphp

@section('content')

<div class="grid grid-cols-12 gap-6">

    <div class="col-span-12 lg:col-span-3 xl:col-span-2">
        @include('settings.partials.subnav')
    </div>

    <div class="col-span-12 lg:col-span-9 xl:col-span-10">

        @if(session('success'))
        <div class="mb-4 p-4 rounded-lg bg-success/10 border border-success/30 flex gap-3">
            <i class="mgc_check_circle_line text-success text-xl mt-0.5 shrink-0"></i>
            <p class="text-sm text-success font-medium">{{ session('success') }}</p>
        </div>
        @endif

        @if($errors->any())
        <div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30 flex gap-3">
            <i class="mgc_alert_line text-danger text-xl mt-0.5 shrink-0"></i>
            <p class="text-sm font-medium text-danger">{{ $errors->first() }}</p>
        </div>
        @endif

        <div class="card mb-6 p-5 text-sm text-gray-600 dark:text-gray-300">
            <p>These rules apply when staff <strong>add a citizen</strong>, <strong>edit a citizen</strong> or <strong>register a minor</strong>. Required fields get a red <span class="text-danger font-semibold">*</span> on the form and the record cannot be saved while they are empty.</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Records already saved are not changed. They only need the missing details the next time someone edits them.</p>
        </div>

        <form action="{{ route('settings.citizen-fields.update') }}" method="POST">
            @csrf
            <fieldset @unless($canEdit) disabled @endunless>

            {{-- Always required --}}
            <div class="card mb-6">
                <div class="card-header">
                    <h5 class="card-title"><i class="mgc_lock_line me-2 text-primary"></i>Always required</h5>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Every citizen record needs these, so they cannot be turned off.</p>
                </div>
                <div class="p-5 flex flex-wrap gap-2">
                    @foreach(Rules::LOCKED as $label)
                    <span class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                        <i class="mgc_lock_line"></i>{{ $label }}
                    </span>
                    @endforeach
                </div>
            </div>

            {{-- Configurable --}}
            <div class="card mb-6">
                <div class="card-header">
                    <h5 class="card-title"><i class="mgc_list_check_line me-2 text-primary"></i>Other fields</h5>
                </div>
                <div class="overflow-x-auto">
                    <table class="table min-w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Field</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase dark:text-gray-400 w-32">Required</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase dark:text-gray-400 w-40">Must be unique</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($groups as $group => $fields)
                            <tr class="bg-gray-50 dark:bg-gray-800">
                                <td colspan="3" class="px-6 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $group }}</td>
                            </tr>
                                @foreach($fields as $f)
                                <tr>
                                    <td class="px-6 py-3 text-gray-800 dark:text-gray-200">
                                        {{ $f['label'] }}
                                        @unless($f['minor'])
                                        <span class="block text-xs text-gray-400">Not on the Register Minor form</span>
                                        @endunless
                                    </td>
                                    <td class="px-6 py-3 text-center">
                                        <input type="checkbox" name="required[]" value="{{ $f['name'] }}" class="form-switch text-primary"
                                               aria-label="{{ $f['label'] }} required" @checked(in_array($f['name'], $required))>
                                    </td>
                                    <td class="px-6 py-3 text-center">
                                        @if($f['canUnique'])
                                            <input type="checkbox" name="unique[]" value="{{ $f['name'] }}" class="form-switch text-primary"
                                                   aria-label="{{ $f['label'] }} must be unique" @checked(in_array($f['name'], $unique))>
                                            @if(($repeats[$f['name']] ?? 0) > 0)
                                            <span class="block text-xs text-warning mt-1">{{ number_format($repeats[$f['name']]) }} {{ $f['name'] === 'email' ? 'emails' : 'numbers' }} already used by 2+ citizens</span>
                                            @endif
                                        @else
                                            <span class="text-gray-300 dark:text-gray-600">—</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700 text-xs text-gray-500 dark:text-gray-400 space-y-1">
                    <p><strong>Must be unique</strong>: no two citizens may have the same value. Archived citizens and walk-ins count too. The message names the citizen who already has it.</p>
                    <p>Family members often share one phone or email, so leave these off unless each resident should have their own. Records that already share a value can still be edited, as long as that value is not changed.</p>
                </div>
            </div>

            {{-- Duplicate check --}}
            <div class="card mb-6">
                <div class="card-header">
                    <h5 class="card-title"><i class="mgc_user_3_line me-2 text-primary"></i>Duplicate person check</h5>
                </div>
                <div class="p-5 text-sm text-gray-600 dark:text-gray-300 space-y-3">
                    <p>A citizen with the same <strong>first name, last name and birthday</strong> as an existing record cannot be saved. Close matches (a typo, the same name with a different birthday) show a warning that staff must confirm.</p>
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="dup_middle_name" value="1" class="form-switch text-primary mt-0.5"
                               @checked(old('dup_middle_name', $config['dup_middle_name']))>
                        <span>
                            <span class="font-medium text-gray-800 dark:text-gray-100">Middle name must also match</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">Turn on when different people in the barangay share a full name and birthday. A different middle name then only shows a warning instead of blocking. A blank middle name or just an initial (e.g. "D.") still counts as a match.</span>
                        </span>
                    </label>
                </div>
            </div>

            @if($canEdit)
            <div class="flex justify-end">
                <button type="submit" class="btn bg-primary text-white">
                    <i class="mgc_save_line me-1"></i> Save Citizen Fields
                </button>
            </div>
            @endif

            </fieldset>
        </form>

        {{-- Additional fields (custom) --}}
        @php
            $cfErr = $errors->getBag('customField');
            $cfJs = $customFields->map(fn ($f) => [
                'id' => $f->id, 'label' => $f->label, 'key' => $f->key, 'type' => $f->type,
                'options' => implode("\n", $f->options ?? []), 'help' => $f->help,
                'is_required' => $f->is_required, 'on_minor' => $f->on_minor, 'is_active' => $f->is_active,
                'url' => route('settings.citizen-fields.custom.update', $f),
            ])->keyBy('id');
        @endphp
        <div class="card mb-6" id="additional-fields">
            <div class="card-header">
                <div class="flex justify-between items-center gap-3 flex-wrap">
                    <div>
                        <h5 class="card-title"><i class="mgc_add_circle_line me-2 text-primary"></i>Additional fields</h5>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Your own fields on the citizen forms (e.g. Blood type, TIN, Religion). Each one has a tag you can put on documents and Barangay IDs.</p>
                    </div>
                    @if($canEdit)
                    <button type="button" onclick="openCfModal(null)" class="btn bg-primary text-white"><i class="mgc_add_line me-1"></i> Add Field</button>
                    @endif
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="table min-w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            @if($canEdit)<th class="px-3 py-3 w-16"></th>@endif
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Field</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Tag</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Type</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Required</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Filled in</th>
                            @if($canEdit)<th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Actions</th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($customFields as $i => $f)
                        <tr>
                            @if($canEdit)
                            <td class="px-3 py-3 whitespace-nowrap">
                                <div class="flex flex-col items-center">
                                    @foreach(['up' => 'mgc_up_line', 'down' => 'mgc_down_line'] as $dir => $icon)
                                    <form method="POST" action="{{ route('settings.citizen-fields.custom.move', $f) }}">
                                        @csrf
                                        <input type="hidden" name="dir" value="{{ $dir }}">
                                        <button type="submit" title="Move {{ $dir }}" aria-label="Move {{ $f->label }} {{ $dir }}"
                                                class="text-gray-400 hover:text-primary disabled:opacity-30 leading-none"
                                                @disabled(($dir === 'up' && $loop->parent->first) || ($dir === 'down' && $loop->parent->last))>
                                            <i class="{{ $icon }}"></i>
                                        </button>
                                    </form>
                                    @endforeach
                                </div>
                            </td>
                            @endif
                            <td class="px-6 py-3 text-gray-800 dark:text-gray-200">
                                <span class="font-medium">{{ $f->label }}</span>
                                @if($f->help)<span class="block text-xs text-gray-400">{{ $f->help }}</span>@endif
                                @if($f->type === 'select')<span class="block text-xs text-gray-400">Choices: {{ implode(', ', $f->options ?? []) }}</span>@endif
                                @unless($f->on_minor)<span class="block text-xs text-gray-400">Not on the Register Minor form</span>@endunless
                            </td>
                            <td class="px-6 py-3">
                                <code class="px-2 py-0.5 rounded text-[11px] font-mono bg-primary/10 text-primary whitespace-nowrap">&#123;&#123; {{ $f->key }} &#125;&#125;</code>
                            </td>
                            <td class="px-6 py-3 text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ $f->typeLabel() }}</td>
                            <td class="px-6 py-3 text-center">
                                @if($f->is_required)
                                    @include('partials.dot-pill', ['tone' => 'red', 'label' => 'Required'])
                                @else
                                    <span class="text-xs text-gray-400">Optional</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-center">
                                @include('partials.dot-pill', $f->is_active ? ['tone' => 'green', 'label' => 'Shown'] : ['tone' => 'gray', 'label' => 'Hidden'])
                            </td>
                            <td class="px-6 py-3 text-right text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ number_format($customUsage[$f->key] ?? 0) }} citizen(s)</td>
                            @if($canEdit)
                            <td class="px-6 py-3 text-right whitespace-nowrap">
                                <button type="button" onclick="openCfModal({{ $f->id }})" class="btn btn-sm bg-primary/25 text-primary hover:bg-primary hover:text-white" title="Edit" aria-label="Edit {{ $f->label }}"><i class="mgc_edit_line"></i></button>
                                <button type="button" onclick="deleteCf({{ $f->id }}, @js($f->label), {{ (int) ($customUsage[$f->key] ?? 0) }})" class="btn btn-sm bg-danger/25 text-danger hover:bg-danger hover:text-white" title="Delete" aria-label="Delete {{ $f->label }}"><i class="mgc_delete_line"></i></button>
                                <form id="del-cf-{{ $f->id }}" method="POST" action="{{ route('settings.citizen-fields.custom.destroy', $f) }}" class="hidden">
                                    @csrf @method('DELETE')
                                </form>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center py-12 text-gray-400">
                            <i class="mgc_box_3_line text-4xl mb-2 block opacity-30"></i>No additional fields yet.
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700 text-xs text-gray-500 dark:text-gray-400 space-y-1">
                <p>The fields appear in <strong>Additional Information</strong> on Add Citizen, Edit Citizen and the citizen profile. Put the tag (e.g. <code>&#123;&#123; blood_type &#125;&#125;</code>) in a document template or on the ID card designer to print the citizen's answer.</p>
                <p><strong>Hidden</strong> fields keep their answers but are left off the forms, and their tags print blank. <strong>Delete</strong> also erases every citizen's answer.</p>
            </div>
        </div>
    </div>
</div>

{{-- Add / edit an additional field --}}
@if($canEdit)
<div id="cf-modal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="cf-modal-title">
    <div class="absolute inset-0 bg-black/50" onclick="closeCfModal()"></div>
    <div class="relative flex items-center justify-center min-h-screen p-4 pointer-events-none">
        <form method="POST" id="cf-form" action="{{ route('settings.citizen-fields.custom.store') }}"
              class="pointer-events-auto w-full max-w-lg bg-white dark:bg-gray-800 rounded-xl shadow-lg">
            @csrf
            <input type="hidden" name="_method" id="cf-method" value="POST">
            <input type="hidden" name="cf_id" id="cf-id" value="">
            <div class="flex justify-between items-center py-3 px-4 border-b dark:border-gray-700">
                <h3 class="font-bold text-gray-800 dark:text-white" id="cf-modal-title">Add Field</h3>
                <button type="button" onclick="closeCfModal()" aria-label="Close"><i class="mgc_close_line text-xl text-gray-500 dark:text-gray-300"></i></button>
            </div>
            <div class="p-4 space-y-3 max-h-[70vh] overflow-y-auto">
                @if($cfErr->any())
                <div class="p-3 rounded-lg bg-danger/10 border border-danger/30 text-sm text-danger">{{ $cfErr->first() }}</div>
                @endif
                <div>
                    <label class="form-label text-sm" for="cf-label">Field name <span class="text-danger">*</span></label>
                    <input type="text" name="label" id="cf-label" class="form-input" maxlength="120" required placeholder="e.g. Blood type">
                </div>
                <div>
                    <label class="form-label text-sm" for="cf-key">Tag for documents and IDs</label>
                    <div class="flex items-center gap-1 font-mono text-sm">
                        <span class="text-gray-400">&#123;&#123;</span>
                        <input type="text" name="key" id="cf-key" class="form-input font-mono" maxlength="40" placeholder="blood_type">
                        <span class="text-gray-400">&#125;&#125;</span>
                    </div>
                    <p class="text-xs text-gray-400 mt-1" id="cf-key-hint">Made from the field name. Small letters, numbers and _ only. It cannot be changed later.</p>
                </div>
                <div>
                    <label class="form-label text-sm" for="cf-type">Type of answer <span class="text-danger">*</span></label>
                    <select name="type" id="cf-type" class="form-select" onchange="cfTypeChanged()">
                        @foreach(\App\Models\CitizenCustomField::TYPES as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="cf-options-wrap" class="hidden">
                    <label class="form-label text-sm" for="cf-options">Choices <span class="text-danger">*</span></label>
                    <textarea name="options" id="cf-options" rows="4" class="form-input w-full" placeholder="One per line, e.g.&#10;A+&#10;A-&#10;B+&#10;O+"></textarea>
                </div>
                <div>
                    <label class="form-label text-sm" for="cf-help">Hint <span class="text-xs font-normal text-gray-400">(optional, shown under the field)</span></label>
                    <input type="text" name="help" id="cf-help" class="form-input" maxlength="255">
                </div>
                <div class="space-y-2 pt-1">
                    <label class="flex items-center gap-3 cursor-pointer text-sm text-gray-700 dark:text-gray-200">
                        <input type="checkbox" name="is_required" id="cf-required" value="1" class="form-switch text-primary"> Required
                    </label>
                    <label class="flex items-center gap-3 cursor-pointer text-sm text-gray-700 dark:text-gray-200">
                        <input type="checkbox" name="on_minor" id="cf-minor" value="1" class="form-switch text-primary"> Also on the Register Minor form
                    </label>
                    <label id="cf-active-wrap" class="hidden flex items-center gap-3 cursor-pointer text-sm text-gray-700 dark:text-gray-200">
                        <input type="checkbox" name="is_active" id="cf-active" value="1" class="form-switch text-primary"> Shown on the forms
                    </label>
                </div>
            </div>
            <div class="flex justify-end gap-2 py-3 px-4 border-t dark:border-gray-700">
                <button type="button" onclick="closeCfModal()" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</button>
                <button type="submit" class="btn bg-primary text-white"><i class="mgc_save_line me-1"></i> Save</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('inline-scripts')
@if($canEdit)
<script>
const CF_FIELDS = @json($cfJs);
let cfKeyTouched = false;

function cfSlug(s) {
    return s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
        .replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').replace(/^[0-9_]+/, '').slice(0, 40);
}
function cfTypeChanged() {
    document.getElementById('cf-options-wrap').classList.toggle('hidden', document.getElementById('cf-type').value !== 'select');
}
function openCfModal(id, old) {
    const f = id ? CF_FIELDS[id] : null;
    const form = document.getElementById('cf-form');
    const key = document.getElementById('cf-key');
    form.reset();
    const v = old || f || {};
    form.action = f ? f.url : @json(route('settings.citizen-fields.custom.store'));
    document.getElementById('cf-method').value = f ? 'PUT' : 'POST';
    document.getElementById('cf-id').value = f ? f.id : '';
    document.getElementById('cf-modal-title').textContent = f ? 'Edit Field' : 'Add Field';
    document.getElementById('cf-label').value = v.label || '';
    key.value = f ? f.key : (v.key || '');
    key.readOnly = !!f;
    key.classList.toggle('bg-gray-100', !!f);
    key.classList.toggle('dark:bg-gray-700', !!f);
    document.getElementById('cf-key-hint').textContent = f
        ? 'The tag cannot be changed, so documents and IDs that use it keep working.'
        : 'Made from the field name. Small letters, numbers and _ only. It cannot be changed later.';
    cfKeyTouched = !!(old && old.key);
    document.getElementById('cf-type').value = v.type || 'text';
    document.getElementById('cf-options').value = v.options || '';
    document.getElementById('cf-help').value = v.help || '';
    document.getElementById('cf-required').checked = !!v.is_required;
    document.getElementById('cf-minor').checked = !!v.on_minor;
    document.getElementById('cf-active').checked = f ? !!v.is_active : true;
    document.getElementById('cf-active-wrap').classList.toggle('hidden', !f);
    cfTypeChanged();
    document.getElementById('cf-modal').classList.remove('hidden');
    setTimeout(() => document.getElementById('cf-label').focus(), 50);
}
function closeCfModal() {
    document.getElementById('cf-modal').classList.add('hidden');
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeCfModal(); });
document.getElementById('cf-label').addEventListener('input', e => {
    const key = document.getElementById('cf-key');
    if (!key.readOnly && !cfKeyTouched) key.value = cfSlug(e.target.value);
});
document.getElementById('cf-key').addEventListener('input', () => { cfKeyTouched = true; });

function deleteCf(id, label, used) {
    Swal.fire({
        title: 'Delete "' + label + '"?',
        text: used > 0
            ? 'The answers of ' + used + ' citizen' + (used === 1 ? '' : 's') + ' will be erased, and its tag will print blank. To keep the answers, edit the field and turn off "Shown on the forms" instead.'
            : 'It will be removed from the citizen forms, and its tag will print blank.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete',
        reverseButtons: true,
        didOpen: () => {
            document.querySelector('.swal2-confirm').style.setProperty('background-color', '#fa5c7c', 'important');
        },
    }).then(r => { if (r.isConfirmed) document.getElementById('del-cf-' + id).submit(); });
}

@if($cfErr->any())
@php
    $cfOld = ['label' => old('label'), 'key' => old('key'), 'type' => old('type'), 'options' => old('options'), 'help' => old('help'),
              'is_required' => (bool) old('is_required'), 'on_minor' => (bool) old('on_minor'), 'is_active' => (bool) old('is_active')];
@endphp
openCfModal({{ (int) old('cf_id') ?: 'null' }}, @json($cfOld));
@endif
</script>
@endif
@endpush
