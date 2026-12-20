{{-- Filters on an attendance's page: period (with custom range), status and name. Print / CSV use the same filters. --}}
<form method="GET" class="px-6 pt-4 pb-2">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="flex flex-wrap gap-3 items-end">
        <div class="min-w-[10rem]">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Period</label>
            <select name="period" class="form-select text-sm w-full" onchange="attPeriod(this)">
                @foreach($periods as $k => $pLabel)
                <option value="{{ $k }}" @selected($period === $k)>{{ $pLabel }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2 {{ $period === 'custom' ? '' : 'hidden' }}" id="att-range">
            <div>
                <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">From</label>
                <input type="date" name="from" value="{{ $from }}" class="form-input text-sm">
            </div>
            <div>
                <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">To</label>
                <input type="date" name="to" value="{{ $to }}" class="form-input text-sm">
            </div>
        </div>
        @if($tab === 'logs')
        <div class="min-w-[9rem]">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Status</label>
            <select name="status" class="form-select text-sm w-full" onchange="this.form.submit()">
                <option value="">Any status</option>
                @foreach(\App\Http\Controllers\AttendanceController::statusOptions($attendance) as $k => $sLabel)
                <option value="{{ $k }}" @selected($status === $k)>{{ $sLabel }}</option>
                @endforeach
            </select>
        </div>
        @elseif($attendance->hasSchedule())
        <div class="min-w-[9rem]">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Sort</label>
            <select name="sort" class="form-select text-sm w-full" onchange="this.form.submit()">
                @foreach(['name' => 'By name', 'late' => 'Most late first', 'absent' => 'Most absent first'] + ($attendance->duty_end ? ['undertime' => 'Most undertime first'] : []) as $k => $sLabel)
                <option value="{{ $k }}" @selected($sort === $k)>{{ $sLabel }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="flex-1 min-w-[12rem]">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Name</label>
            <div class="relative">
                <i class="mgc_search_line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search a name…" class="form-input ps-9 text-sm w-full">
            </div>
        </div>
        <div class="flex gap-2 pb-0.5">
            <button type="submit" class="btn bg-primary text-white"><i class="mgc_search_line me-1"></i>Filter</button>
            @if(request()->hasAny(['period', 'status', 'search', 'sort']))
            <a href="{{ route('attendance.show', ['attendance' => $attendance, 'tab' => $tab]) }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_close_line me-1"></i>Clear</a>
            @endif
        </div>
    </div>
</form>
@push('inline-scripts')
<script>
function attPeriod(sel) {
    const custom = sel.value === 'custom';
    document.getElementById('att-range').classList.toggle('hidden', !custom);
    if (!custom) sel.form.submit();
}
</script>
@endpush
