@extends('layouts.vertical', [
    'title'         => 'Ayuda',
    'sub_title'     => 'Services',
    'sub_title_url' => route('ayuda.index'),
    'tagline'       => 'Aid distributions: who qualifies, who has claimed, per zone',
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

<div class="card">
    <div class="card-header">
        <div class="flex justify-between items-center">
            <h4 class="card-title">Ayuda</h4>
            <div class="flex gap-2">
                <a href="{{ route('ayuda.dashboard') }}" class="btn bg-primary/25 text-primary hover:bg-primary hover:text-white"><i class="mgc_chart_bar_line me-1"></i>Dashboard</a>
                @can('ayuda.create')
                <a href="{{ route('ayuda.create') }}" class="btn bg-primary text-white"><i class="mgc_add_line me-1"></i>New ayuda</a>
                @endcan
            </div>
        </div>
    </div>

    <form method="GET" class="px-6 pt-4 pb-2 flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[13rem]">
            <div class="relative">
                <i class="mgc_search_line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Ayuda name…" class="form-input ps-9 text-sm w-full">
            </div>
        </div>
        <select name="status" class="form-select text-sm w-44" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach(\App\Models\Ayuda::STATUSES as $k => [$label])
            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn bg-primary text-white"><i class="mgc_search_line me-1"></i>Filter</button>
        @if(request()->hasAny(['search', 'status']))
        <a href="{{ route('ayuda.index') }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_close_line me-1"></i>Clear</a>
        @endif
    </form>

    <div class="overflow-x-auto mt-2">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Ayuda</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Given</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Who</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Claimed</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($ayudas as $a)
                @php $pct = $a->recipients_count ? round($a->claimed_count / $a->recipients_count * 100) : 0; @endphp
                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 cursor-pointer" onclick="if (!event.target.closest('a')) location.href='{{ route('ayuda.show', $a) }}'">
                    <td class="px-5 py-3 align-top">
                        <a href="{{ route('ayuda.show', $a) }}" class="font-medium text-gray-800 dark:text-gray-100 hover:text-primary">{{ $a->name }}</a>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $a->distribution_date?->format('M d, Y') ?? 'No date set' }} · {{ $a->unitLabel() }}</p>
                    </td>
                    <td class="px-5 py-3 align-top text-gray-700 dark:text-gray-300">{{ $a->givenLabel() }}</td>
                    <td class="px-5 py-3 align-top text-xs text-gray-600 dark:text-gray-300 max-w-xs">{{ implode(' · ', $a->rulesSummary()) }}</td>
                    <td class="px-5 py-3 align-top whitespace-nowrap">
                        <p class="text-gray-800 dark:text-gray-100">{{ number_format($a->claimed_count) }} / {{ $a->unitCount($a->recipients_count) }}</p>
                        <div class="w-28 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full mt-1"><div class="h-1.5 rounded-full bg-success" style="width: {{ $pct }}%"></div></div>
                    </td>
                    <td class="px-5 py-3 align-top">@include('partials.dot-pill', ['label' => $a->statusLabel(), 'tone' => $a->statusTone()])</td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-12 text-gray-400">
                    <i class="mgc_gift_line text-4xl mb-2 block opacity-30"></i>
                    {{ request()->hasAny(['search', 'status']) ? 'No ayuda matches these filters.' : 'No ayuda yet. Create one to make a list of recipients.' }}
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($ayudas->hasPages())
    <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">{{ $ayudas->links() }}</div>
    @endif
</div>
@endsection
