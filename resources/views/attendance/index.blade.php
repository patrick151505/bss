@extends('layouts.vertical', [
    'title'         => 'Attendance',
    'sub_title'     => 'Services',
    'sub_title_url' => route('attendance.index'),
    'tagline'       => 'Time In and Time Out at the kiosk with the Barangay ID',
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

@include('attendance._kiosk-off')

<div class="card">
    <div class="card-header">
        <div class="flex justify-between items-center gap-3">
            <h4 class="card-title">Attendances <span class="text-sm font-normal text-gray-400">({{ $attendances->count() }})</span></h4>
            @can('attendance.manage')
            <a href="{{ route('attendance.create') }}" class="btn bg-primary text-white"><i class="mgc_add_line me-1"></i>Create attendance</a>
            @endcan
        </div>
    </div>
    <div class="px-6 pt-4">
        <div class="p-3 rounded-lg bg-info/10 border border-info/30 flex gap-3 text-sm text-gray-700 dark:text-gray-300">
            <i class="mgc_information_line text-info text-lg shrink-0"></i>
            <p>Each attendance (for example <b>Employee Attendance</b> or <b>Tanod Duty</b>) sets who can Time In and Time Out at the kiosk and from / until which date. Open one to see its time logs and the hours per person, and to print or export them.</p>
        </div>
    </div>
    <div class="overflow-x-auto mt-3">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Attendance</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Who can time in</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Dates</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Included</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Today</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Timed in now</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($attendances as $a)
                @php [$stLabel, $stPill, $stDot] = $a->stateInfo(); @endphp
                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 cursor-pointer {{ $a->state() === 'inactive' ? 'opacity-70' : '' }}" onclick="if (!event.target.closest('a')) location.href='{{ route('attendance.show', $a) }}'">
                    <td class="px-5 py-3 align-top">
                        <a href="{{ route('attendance.show', $a) }}" class="font-medium text-gray-800 dark:text-gray-100 hover:text-primary">{{ $a->name }}</a>
                        @if($a->description)<p class="text-xs text-gray-500 dark:text-gray-400 max-w-xs">{{ $a->description }}</p>@endif
                    </td>
                    <td class="px-5 py-3 align-top text-gray-700 dark:text-gray-300">{{ $a->conditionsText() }}</td>
                    <td class="px-5 py-3 align-top whitespace-nowrap text-gray-700 dark:text-gray-300">{{ $a->periodText() }}</td>
                    <td class="px-5 py-3 align-top text-right tabular-nums text-gray-800 dark:text-gray-200">{{ number_format($included[$a->id] ?? 0) }}</td>
                    <td class="px-5 py-3 align-top text-right tabular-nums text-gray-800 dark:text-gray-200">{{ number_format($today[$a->id] ?? 0) }}</td>
                    <td class="px-5 py-3 align-top text-right tabular-nums {{ ($inNow[$a->id] ?? 0) ? 'text-primary font-semibold' : 'text-gray-400' }}">{{ number_format($inNow[$a->id] ?? 0) }}</td>
                    <td class="px-5 py-3 align-top">
                        <span class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-medium whitespace-nowrap {{ $stPill }}">
                            <span class="w-1.5 h-1.5 inline-block {{ $stDot }} rounded-full"></span>{{ $stLabel }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-12 text-gray-400">
                    <i class="mgc_time_line text-4xl mb-2 block opacity-30"></i>No attendance yet.
                    @can('attendance.manage')<a href="{{ route('attendance.create') }}" class="text-primary hover:underline">Create the first one</a> so people can Time In at the kiosk.@endcan
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
