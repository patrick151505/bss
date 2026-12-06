@php $editing = $incident->exists; @endphp
@extends('layouts.vertical', [
    'title'       => $editing ? 'Edit Incident' : 'New Incident',
    'tagline'     => $editing ? $incident->name : 'Open an incident when a disaster comes, then check evacuees in',
    'breadcrumbs' => array_values(array_filter([
        ['label' => 'BDRRM', 'url' => route('bdrrm.index')],
        $editing ? ['label' => $incident->name, 'url' => route('bdrrm.show', $incident)] : null,
        ['label' => $editing ? 'Edit' : 'New incident', 'url' => ''],
    ])),
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@section('content')
@php
    $pickedZones   = collect(old('zones', $incident->zones ?? []))->map(fn ($v) => (int) $v)->all();
    $pickedCenters = collect(old('centers', $editing ? $incident->centers->pluck('id')->all() : $centers->pluck('id')->all()))->map(fn ($v) => (int) $v)->all();
@endphp

@if($errors->any())
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30 flex gap-3">
    <i class="mgc_alert_line text-danger text-xl mt-0.5 shrink-0"></i>
    <ul class="text-sm text-danger font-medium list-disc ps-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<form method="POST" action="{{ $editing ? route('bdrrm.update', $incident) : route('bdrrm.store') }}" class="grid lg:grid-cols-3 gap-6">
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="lg:col-span-2 space-y-6">
        <div class="card">
            <div class="card-header"><h4 class="card-title">Incident</h4></div>
            <div class="p-6 grid md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $incident->name) }}" class="form-input w-full" placeholder="e.g. Typhoon Kristine" required maxlength="150">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Type <span class="text-danger">*</span></label>
                    <select name="type" class="form-select w-full">
                        @foreach(\App\Models\BdrrmIncident::TYPES as $k => [$label])
                        <option value="{{ $k }}" @selected(old('type', $incident->type) === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Alert level</label>
                    <input type="text" name="alert_level" value="{{ old('alert_level', $incident->alert_level) }}" class="form-input w-full" placeholder="e.g. Signal No. 3, Red rainfall warning" maxlength="100">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Started <span class="text-danger">*</span></label>
                    <input type="datetime-local" name="started_at" value="{{ old('started_at', $incident->started_at?->format('Y-m-d\TH:i')) }}" class="form-input w-full" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Ended</label>
                    <input type="datetime-local" name="ended_at" value="{{ old('ended_at', $incident->ended_at?->format('Y-m-d\TH:i')) }}" class="form-input w-full">
                    <p class="text-xs text-gray-400 mt-1">Leave blank while it is ongoing. Closing the incident fills this in.</p>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes</label>
                    <textarea name="description" rows="3" class="form-textarea w-full" maxlength="2000" placeholder="What happened, instructions for center staff…">{{ old('description', $incident->description) }}</textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="flex justify-between items-center">
                    <h4 class="card-title">Affected zones</h4>
                    <button type="button" class="text-xs text-primary hover:underline" onclick="document.querySelectorAll('.zone-cb').forEach(c => c.checked = false)">Clear (all zones)</button>
                </div>
            </div>
            <div class="p-6">
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">The dashboard checks that every household in these zones is accounted for. Tick none if the whole barangay is affected.</p>
                <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-2">
                    @foreach($zones as $z)
                    <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                        <input type="checkbox" name="zones[]" value="{{ $z->id }}" class="form-checkbox rounded text-primary zone-cb" @checked(in_array($z->id, $pickedZones, true))>{{ $z->description }}
                    </label>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="card">
            <div class="card-header"><h4 class="card-title">Open evacuation centers</h4></div>
            <div class="p-6 space-y-2">
                @forelse($centers as $c)
                <label class="flex items-start gap-2 text-sm text-gray-700 dark:text-gray-200">
                    <input type="checkbox" name="centers[]" value="{{ $c->id }}" class="form-checkbox rounded text-primary mt-0.5" @checked(in_array($c->id, $pickedCenters, true))>
                    <span>{{ $c->name }}<span class="block text-xs text-gray-400">{{ collect([$c->zone?->description, $c->capacity ? 'for ' . number_format($c->capacity) . ' persons' : null])->filter()->implode(' · ') }}</span></span>
                </label>
                @empty
                <p class="text-sm text-gray-400">No evacuation centers yet. <a href="{{ route('bdrrm.centers.index') }}" class="text-primary hover:underline">Add them here</a>.</p>
                @endforelse
                <p class="text-xs text-gray-400 pt-2">Staff can only check people in at the centers ticked here. You can open more later.</p>
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn bg-primary text-white flex-1"><i class="mgc_check_line me-1"></i>{{ $editing ? 'Save' : 'Open incident' }}</button>
            <a href="{{ $editing ? route('bdrrm.show', $incident) : route('bdrrm.index') }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</a>
        </div>
    </div>
</form>
@endsection
