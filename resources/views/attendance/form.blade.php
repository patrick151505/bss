@php
    use App\Models\Attendance;
    $A = $attendance;
    $editing = $A->exists;
    $selTags = old('tag_ids', $A->tagIds());
    $selFlags = old('flags', $A->flagList());
    $noEnd = old('no_end', $editing ? ($A->ends_on === null ? '1' : '') : '1');
    $hasSched = (bool) old('has_schedule', $A->hasSchedule());
    $selDays = array_map('intval', (array) old('duty_days', $A->hasSchedule() ? $A->dutyDays() : Attendance::WEEKDAYS));
@endphp
@extends('layouts.vertical', [
    'title'       => $editing ? 'Edit Attendance' : 'Create Attendance',
    'breadcrumbs' => array_values(array_filter([
        ['label' => 'Attendance', 'url' => route('attendance.index')],
        $editing ? ['label' => $A->name, 'url' => route('attendance.show', $A)] : null,
        ['label' => $editing ? 'Edit' : 'Create', 'url' => ''],
    ])),
    'tagline'     => 'Who can Time In and Time Out at the kiosk, and until when',
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@section('content')

@if($errors->any())
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30 flex gap-3">
    <i class="mgc_alert_line text-danger text-xl mt-0.5 shrink-0"></i>
    <div class="text-sm text-danger font-medium">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
</div>
@endif

<form method="POST" action="{{ $editing ? route('attendance.update', $A) : route('attendance.store') }}" id="att-form">
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="grid lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-5">
            <div class="card p-6 space-y-4">
                <div>
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Attendance name <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $A->name) }}" maxlength="150" required class="form-input w-full" placeholder="e.g. Employee Attendance, Tanod Duty">
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Shown on the kiosk after Time In / Time Out.</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Description</label>
                    <input type="text" name="description" value="{{ old('description', $A->description) }}" maxlength="500" class="form-input w-full" placeholder="Optional, e.g. Barangay hall staff, Mon–Fri">
                </div>
            </div>

            <div class="card p-6">
                <h4 class="font-semibold text-gray-800 dark:text-gray-100">Who can time in</h4>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">A person must meet <b>every</b> condition you set below. Set at least one.</p>

                <div class="mb-5">
                    <div class="flex items-center justify-between gap-3 flex-wrap mb-2">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Tags</label>
                        <div class="flex gap-4 text-sm text-gray-700 dark:text-gray-300">
                            <label class="inline-flex items-center gap-1.5"><input type="radio" name="tag_match" value="any" class="form-radio text-primary" @checked(old('tag_match', $A->tag_match ?? 'any') !== 'all')> Has <b>any</b> of these</label>
                            <label class="inline-flex items-center gap-1.5"><input type="radio" name="tag_match" value="all" class="form-radio text-primary" @checked(old('tag_match', $A->tag_match) === 'all')> Has <b>all</b> of these</label>
                        </div>
                    </div>
                    @if($tags->isEmpty())
                    <p class="text-sm text-gray-400">No tags yet. Add tags under Citizens → Tags (for example "Employee").</p>
                    @else
                    <div class="flex flex-wrap gap-2">
                        @foreach($tags as $t)
                        <label class="inline-flex items-center gap-2 py-1.5 px-3 rounded-full border border-gray-200 dark:border-gray-600 cursor-pointer text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <input type="checkbox" name="tag_ids[]" value="{{ $t->id }}" class="form-checkbox rounded text-primary" @checked(in_array($t->id, array_map('intval', (array) $selTags)))>
                            <span class="w-2.5 h-2.5 rounded-full inline-block" style="background:{{ $t->color }}"></span>{{ $t->name }}
                        </label>
                        @endforeach
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Tip: tag your employees (e.g. "Employee") and pick that tag here. Only tags still in force count; a tag past its end date stops the person from timing in until it is renewed.</p>
                    @endif
                </div>

                <div class="mb-5">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-2">Groups</label>
                    <div class="flex flex-wrap gap-x-6 gap-y-2">
                        @foreach(Attendance::FLAGS as $k => $label)
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                            <input type="checkbox" name="flags[]" value="{{ $k }}" class="form-checkbox rounded text-primary" @checked(in_array($k, (array) $selFlags))> {{ $label }}
                        </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-2">Age</label>
                    <div class="flex items-center gap-3 flex-wrap text-sm text-gray-700 dark:text-gray-300">
                        <span>From</span>
                        <input type="number" name="age_min" value="{{ old('age_min', $A->age_min) }}" min="0" max="150" class="form-input w-24" placeholder="Any">
                        <span>to</span>
                        <input type="number" name="age_max" value="{{ old('age_max', $A->age_max) }}" min="0" max="150" class="form-input w-24" placeholder="Any">
                        <span>years old</span>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">People without a birthday on record are left out when an age is set.</p>
                </div>
            </div>

            {{-- Duty hours: who is late, left early or absent --}}
            <div class="card p-6">
                <label class="flex items-center justify-between gap-3 cursor-pointer">
                    <span>
                        <span class="font-semibold text-gray-800 dark:text-gray-100 block">Duty hours</span>
                        <span class="text-sm text-gray-500 dark:text-gray-400">Set the start time and grace to see who is late, the end time for undertime, and the duty days for absences.</span>
                    </span>
                    <input type="hidden" name="has_schedule" value="0">
                    <input type="checkbox" name="has_schedule" value="1" id="att-sched" class="form-switch text-primary shrink-0" @checked($hasSched)>
                </label>

                <div id="att-sched-body" class="mt-5 space-y-4 {{ $hasSched ? '' : 'hidden' }}">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Duty starts <span class="text-danger">*</span></label>
                            <input type="time" name="duty_start" id="att-dstart" value="{{ old('duty_start', $A->duty_start ? substr($A->duty_start, 0, 5) : '08:00') }}" class="form-input w-full">
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Grace (minutes)</label>
                            <input type="number" name="grace_minutes" id="att-grace" value="{{ old('grace_minutes', $A->exists ? $A->grace_minutes : 15) }}" min="0" max="240" class="form-input w-full">
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Duty ends</label>
                            <input type="time" name="duty_end" value="{{ old('duty_end', $A->duty_end ? substr($A->duty_end, 0, 5) : ($A->exists ? '' : '17:00')) }}" class="form-input w-full">
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 p-3 rounded-lg bg-gray-50 dark:bg-gray-700/50" id="att-sched-eg"></p>

                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-2">Duty days <span class="text-danger">*</span></label>
                        <div class="flex flex-wrap gap-2">
                            @foreach(Attendance::DAYS as $n => $dName)
                            <label class="inline-flex items-center gap-2 py-1.5 px-3 rounded-full border border-gray-200 dark:border-gray-600 cursor-pointer text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <input type="checkbox" name="duty_days[]" value="{{ $n }}" class="form-checkbox rounded text-primary" @checked(in_array($n, $selDays))> {{ $dName }}
                            </label>
                            @endforeach
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Only duty days count for late, undertime and absent. A Time In on another day still counts its hours.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-5">
            <div class="card p-6">
                <h4 class="font-semibold text-gray-800 dark:text-gray-100 mb-3">Dates</h4>
                <div class="space-y-3">
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Start date</label>
                        <input type="date" name="starts_on" value="{{ old('starts_on', $A->starts_on?->format('Y-m-d')) }}" class="form-input w-full">
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Until</label>
                        <input type="date" name="ends_on" id="att-ends" value="{{ old('ends_on', $A->ends_on?->format('Y-m-d')) }}" class="form-input w-full {{ $noEnd ? 'hidden' : '' }}">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200 mt-2">
                            <input type="checkbox" name="no_end" value="1" id="att-noend" class="form-checkbox rounded text-primary" @checked($noEnd)> No end date
                        </label>
                    </div>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-3">People can Time In only from the start date up to the last day. Someone still timed in after the last day can still Time Out.</p>
            </div>

            <div class="card p-6">
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Citizens included now</p>
                <p class="text-3xl font-bold text-gray-800 dark:text-gray-100 mt-1" id="att-count">—</p>
                <p class="text-sm text-gray-600 dark:text-gray-300 mt-2" id="att-text">{{ $A->conditionsText() }}</p>
            </div>

            <div class="card p-6">
                <label class="flex items-center justify-between gap-3 cursor-pointer">
                    <span>
                        <span class="text-sm font-medium text-gray-800 dark:text-gray-100 block">Active</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">Turn off to stop Time In right away. Its time logs stay on record.</span>
                    </span>
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="form-switch text-primary" @checked(old('is_active', $A->is_active))>
                </label>
            </div>

            <div class="flex gap-2">
                <a href="{{ $editing ? route('attendance.show', $A) : route('attendance.index') }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_arrow_left_line me-1"></i>Back</a>
                <button type="submit" class="btn bg-primary text-white flex-1"><i class="mgc_check_line me-1"></i>{{ $editing ? 'Save' : 'Create attendance' }}</button>
            </div>

            @if($editing)
            <div class="card p-6">
                @if($A->logs()->exists())
                <p class="text-xs text-gray-500 dark:text-gray-400">This attendance has time logs, so it can't be deleted. Set an end date or turn off Active instead.</p>
                @else
                <button type="button" class="btn bg-danger/25 text-danger hover:bg-danger hover:text-white w-full" onclick='attDelete(@json($A->name))'><i class="mgc_delete_line me-1"></i>Delete attendance</button>
                @endif
            </div>
            @endif
        </div>
    </div>
</form>

@if($editing)
<form method="POST" action="{{ route('attendance.destroy', $A) }}" id="att-delete-form" class="hidden">@csrf @method('DELETE')</form>
@endif

@endsection

@push('inline-scripts')
<script>
(() => {
    const form = document.getElementById('att-form');
    const noEnd = document.getElementById('att-noend'), ends = document.getElementById('att-ends');
    noEnd.addEventListener('change', () => { ends.classList.toggle('hidden', noEnd.checked); if (!noEnd.checked) ends.focus(); });

    // Duty hours: show / hide, and a worked example of the grace.
    const sched = document.getElementById('att-sched'), schedBody = document.getElementById('att-sched-body');
    sched.addEventListener('change', () => schedBody.classList.toggle('hidden', !sched.checked));
    const fmt = mins => { const h = Math.floor(mins / 60) % 24, m = mins % 60; return `${h % 12 || 12}:${String(m).padStart(2, '0')} ${h < 12 ? 'AM' : 'PM'}`; };
    function example() {
        const v = document.getElementById('att-dstart').value, g = Math.max(0, parseInt(document.getElementById('att-grace').value || '0', 10) || 0);
        const box = document.getElementById('att-sched-eg');
        if (!v) { box.textContent = 'Set when duty starts.'; return; }
        const [h, m] = v.split(':').map(Number), start = h * 60 + m;
        box.innerHTML = `Example: Time In up to <b>${fmt(start + g)}</b> is on time. Time In at <b>${fmt(start + g + 1)}</b> is <b>Late ${g + 1} min</b> (counted from ${fmt(start)}).`;
    }
    ['att-dstart', 'att-grace'].forEach(id => document.getElementById(id).addEventListener('input', example));
    example();

    let timer = null, seq = 0;
    async function refresh() {
        const my = ++seq;
        const body = new FormData(form);
        body.delete('_method');
        try {
            const res = await fetch(@json(route('attendance.count')), {
                method: 'POST', body, credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok || my !== seq) return;
            const d = await res.json();
            document.getElementById('att-count').textContent = d.count === null ? '—' : Number(d.count).toLocaleString();
            document.getElementById('att-text').textContent = d.text;
        } catch (e) { /* keep the last count */ }
    }
    form.addEventListener('change', e => { if (!['starts_on', 'ends_on', 'no_end', 'is_active', 'name', 'description', 'has_schedule', 'duty_start', 'duty_end', 'grace_minutes', 'duty_days[]'].includes(e.target.name)) { clearTimeout(timer); timer = setTimeout(refresh, 250); } });
    form.addEventListener('input', e => { if (e.target.type === 'number' && e.target.name !== 'grace_minutes') { clearTimeout(timer); timer = setTimeout(refresh, 400); } });
    refresh();
})();
function attDelete(name) {
    Swal.fire({
        title: 'Delete this attendance?',
        text: `"${name}" has no time logs yet, so it can be deleted.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete',
        reverseButtons: true,
        didOpen: () => {
            document.querySelector('.swal2-confirm').style.setProperty('background-color', '#fa5c7c', 'important');
        },
    }).then(r => { if (r.isConfirmed) document.getElementById('att-delete-form').submit(); });
}
</script>
@endpush
