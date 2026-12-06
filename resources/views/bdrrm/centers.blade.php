@extends('layouts.vertical', [
    'title'         => 'Evacuation Centers',
    'sub_title'     => 'BDRRM',
    'sub_title_url' => route('bdrrm.index'),
    'tagline'       => 'Schools, covered courts and other places people evacuate to',
    'mode'          => $mode ?? '',
    'demo'          => $demo ?? '',
])

@section('content')

@foreach(['success' => ['success', 'mgc_check_circle_line'], 'error' => ['danger', 'mgc_alert_line']] as $key => [$tone, $icon])
@if(session($key))
<div class="mb-4 p-4 rounded-lg bg-{{ $tone }}/10 border border-{{ $tone }}/30 flex gap-3">
    <i class="{{ $icon }} text-{{ $tone }} text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-{{ $tone }} font-medium">{{ session($key) }}</p>
</div>
@endif
@endforeach
@if($errors->any())
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30 flex gap-3">
    <i class="mgc_alert_line text-danger text-xl mt-0.5 shrink-0"></i>
    <ul class="text-sm text-danger font-medium list-disc ps-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<div class="card">
    <div class="card-header">
        <div class="flex justify-between items-center">
            <h4 class="card-title">Evacuation centers</h4>
            @can('bdrrm.manage')
            <button type="button" class="btn bg-primary text-white" onclick="openCenter(null)"><i class="mgc_add_line me-1"></i>Add center</button>
            @endcan
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Center</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Zone</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Capacity</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Contact</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Used in</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                    @can('bdrrm.manage')<th class="px-6 py-3"></th>@endcan
                </tr>
            </thead>
            <tbody>
                @forelse($centers as $c)
                <tr class="border-b dark:border-gray-700">
                    <td class="px-5 py-3">
                        <p class="font-medium text-gray-800 dark:text-gray-100">{{ $c->name }}</p>
                        @if($c->address)<p class="text-xs text-gray-500 dark:text-gray-400">{{ $c->address }}</p>@endif
                    </td>
                    <td class="px-5 py-3 text-gray-700 dark:text-gray-200">{{ $c->zone?->description ?? '—' }}</td>
                    <td class="px-5 py-3 text-gray-700 dark:text-gray-200">{{ $c->capacity ? number_format($c->capacity) . ' persons' : '—' }}</td>
                    <td class="px-5 py-3 text-gray-700 dark:text-gray-200">{{ collect([$c->contact_person, $c->contact_number])->filter()->implode(' · ') ?: '—' }}</td>
                    <td class="px-5 py-3 text-gray-700 dark:text-gray-200">{{ $c->incidents_count }} incident{{ $c->incidents_count === 1 ? '' : 's' }}</td>
                    <td class="px-5 py-3">@include('partials.dot-pill', $c->is_active ? ['label' => 'Active', 'tone' => 'green'] : ['label' => 'Hidden', 'tone' => 'gray'])</td>
                    @can('bdrrm.manage')
                    <td class="px-5 py-3 text-end whitespace-nowrap">
                        <button type="button" class="btn btn-sm bg-primary text-white" title="Edit" onclick="openCenter({{ json_encode($c->only(['id', 'name', 'zone_id', 'address', 'capacity', 'contact_person', 'contact_number', 'is_active'])) }})"><i class="mgc_edit_line"></i></button>
                        <form id="del-center-{{ $c->id }}" method="POST" action="{{ route('bdrrm.centers.destroy', $c) }}" class="inline">@csrf @method('DELETE')
                            <button type="button" class="btn btn-sm bg-danger/25 text-danger hover:bg-danger hover:text-white" title="Delete" onclick="deleteCenter({{ $c->id }}, {{ $c->incidents_count ? 'true' : 'false' }})"><i class="mgc_delete_line"></i></button>
                        </form>
                    </td>
                    @endcan
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-12 text-gray-400">
                    <i class="mgc_building_4_line text-4xl mb-2 block opacity-30"></i>No evacuation centers yet.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@can('bdrrm.manage')
<button type="button" id="center-modal-btn" data-fc-type="modal" data-fc-target="center-modal" class="hidden"></button>
<div id="center-modal" class="fc-modal hidden w-full h-full fixed top-0 start-0 z-50">
    <div class="fc-modal-open:opacity-100 fc-modal-open:duration-500 opacity-0 transition-all sm:max-w-lg sm:w-full m-3 sm:mx-auto">
        <form id="center-form" method="POST" action="{{ route('bdrrm.centers.store') }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-lg">
            @csrf
            <input type="hidden" name="_method" id="center-method" value="POST">
            <div class="flex justify-between items-center py-3 px-4 border-b dark:border-gray-700">
                <h3 id="center-title" class="font-bold text-gray-800 dark:text-white">Add center</h3>
                <button type="button" data-fc-dismiss="modal"><i class="mgc_close_line text-xl"></i></button>
            </div>
            <div class="p-4 grid grid-cols-2 gap-3">
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="c-name" class="form-input w-full" required maxlength="150" placeholder="e.g. Barangay Covered Court">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Zone</label>
                    <select name="zone_id" id="c-zone_id" class="form-select w-full">
                        <option value="">—</option>
                        @foreach($zones as $z)<option value="{{ $z->id }}">{{ $z->description }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Capacity (persons)</label>
                    <input type="number" name="capacity" id="c-capacity" min="1" class="form-input w-full">
                </div>
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Address / landmark</label>
                    <input type="text" name="address" id="c-address" class="form-input w-full" maxlength="255">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Contact person</label>
                    <input type="text" name="contact_person" id="c-contact_person" class="form-input w-full" maxlength="150">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Contact number</label>
                    <input type="text" name="contact_number" id="c-contact_number" class="form-input w-full" maxlength="50">
                </div>
                <label id="c-active-wrap" class="col-span-2 hidden items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                    <input type="checkbox" name="is_active" id="c-is_active" value="1" class="form-checkbox rounded text-primary">Active (can be opened for new incidents)
                </label>
            </div>
            <div class="flex justify-end gap-2 py-3 px-4 border-t dark:border-gray-700">
                <button type="button" data-fc-dismiss="modal" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</button>
                <button type="submit" class="btn bg-primary text-white">Save</button>
            </div>
        </form>
    </div>
</div>
@endcan
@endsection

@push('inline-scripts')
<script>
const UPDATE_URL = @json(route('bdrrm.centers.update', '__ID__'));
const STORE_URL  = @json(route('bdrrm.centers.store'));
function openCenter(c) {
    const f = document.getElementById('center-form');
    f.reset();
    document.getElementById('center-title').textContent = c ? 'Edit center' : 'Add center';
    f.action = c ? UPDATE_URL.replace('__ID__', c.id) : STORE_URL;
    document.getElementById('center-method').value = c ? 'PUT' : 'POST';
    const wrap = document.getElementById('c-active-wrap');
    wrap.classList.toggle('hidden', !c); wrap.classList.toggle('flex', !!c);
    if (c) {
        ['name', 'zone_id', 'address', 'capacity', 'contact_person', 'contact_number'].forEach(k => document.getElementById('c-' + k).value = c[k] ?? '');
        document.getElementById('c-is_active').checked = !!c.is_active;
    }
    document.getElementById('center-modal-btn').click();
}
function deleteCenter(id, used) {
    Swal.fire({
        title: used ? 'Hide this center?' : 'Delete this center?',
        text: used ? 'It was used in an incident, so it will be hidden instead of deleted. Past records stay.' : 'This cannot be undone.',
        icon: 'warning', showCancelButton: true, confirmButtonText: used ? 'Hide' : 'Delete', reverseButtons: true,
        didOpen: () => document.querySelector('.swal2-confirm').style.setProperty('background-color', '#fa5c7c', 'important'),
    }).then(r => { if (r.isConfirmed) document.getElementById('del-center-' + id).submit(); });
}
</script>
<style>.swal2-cancel.swal2-styled { background-color: #6c757d !important; }</style>
@endpush
