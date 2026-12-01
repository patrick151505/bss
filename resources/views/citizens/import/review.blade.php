@extends('layouts.vertical', [
    'title'       => 'Check Import',
    'tagline'     => 'Nothing is saved yet. Check the rows, then import.',
    'breadcrumbs' => [
        ['label' => 'Citizens', 'url' => route('citizens.index')],
        ['label' => 'Import',   'url' => route('citizens.import.form')],
        ['label' => 'Check',    'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@php
    $okCount = count($ready);
    $simCount = count($similar);
    $badCount = count($failed);
    $yn = fn ($v) => $v ? 'Yes' : 'No';
@endphp

@section('content')

{{-- Summary --}}
<div class="card p-5 mb-6">
    <div class="flex flex-wrap items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
        <i class="mgc_file_check_line text-primary text-xl"></i>
        <span class="font-medium text-gray-800 dark:text-gray-100">{{ $filename }}</span>
        <span>· {{ number_format($total) }} {{ Str::plural('person', $total) }} in the file</span>
        @if($samples)<span class="text-gray-400">· sample row skipped</span>@endif
    </div>
    @if($ignored)
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
            <i class="mgc_information_line"></i> These columns are not imported and were left out: {{ implode(', ', $ignored) }}
        </p>
    @endif
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="card p-5">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-success/10 flex items-center justify-center shrink-0">
                <i class="mgc_check_circle_line text-success text-2xl"></i>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase tracking-wide">Ready to import</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ number_format($okCount) }}</p>
            </div>
        </div>
    </div>
    <div class="card p-5">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-warning/10 flex items-center justify-center shrink-0">
                <i class="mgc_warning_line text-warning text-2xl"></i>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase tracking-wide">Maybe already recorded</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ number_format($simCount) }}</p>
            </div>
        </div>
    </div>
    <div class="card p-5">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-danger/10 flex items-center justify-center shrink-0">
                <i class="mgc_close_circle_line text-danger text-2xl"></i>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase tracking-wide">With problems (skipped)</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ number_format($badCount) }}</p>
            </div>
        </div>
    </div>
</div>

{{-- Rows with problems --}}
@if($badCount)
<div class="card mb-6">
    <div class="card-header">
        <div class="flex justify-between items-center">
            <h4 class="card-title text-danger">Rows with problems</h4>
            <span class="text-xs text-gray-500 dark:text-gray-400">Fix these in your spreadsheet and upload again, or import the others now.</span>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400 w-16">Row</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Problem</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach(array_slice($failed, 0, 500) as $r)
                <tr>
                    <td class="px-5 py-2 text-gray-500 dark:text-gray-400">{{ $r['row'] }}</td>
                    <td class="px-5 py-2 text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ $r['name'] ?: '(no name)' }}</td>
                    <td class="px-5 py-2 text-danger">
                        <ul class="list-disc ps-4 space-y-0.5">
                            @foreach($r['errors'] as $e)<li>{{ $e }}</li>@endforeach
                        </ul>
                    </td>
                </tr>
                @endforeach
                @if($badCount > 500)
                <tr><td colspan="3" class="px-5 py-2 text-gray-400 text-xs">… and {{ number_format($badCount - 500) }} more.</td></tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- Possible duplicates --}}
@if($simCount)
<div class="card mb-6">
    <div class="card-header">
        <div class="flex justify-between items-center">
            <h4 class="card-title text-warning">Maybe already recorded</h4>
            <span class="text-xs text-gray-500 dark:text-gray-400">Skipped unless you tick "Also import these" below.</span>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400 w-16">Row</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Name in the file</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Birthday</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Looks like</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach(array_slice($similar, 0, 500) as $r)
                <tr>
                    <td class="px-5 py-2 text-gray-500 dark:text-gray-400">{{ $r['row'] }}</td>
                    <td class="px-5 py-2 text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ $r['name'] }}</td>
                    <td class="px-5 py-2 text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ \Carbon\Carbon::parse($r['data']['bday'])->format('M d, Y') }}</td>
                    <td class="px-5 py-2 text-warning">{{ $r['similar'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- Ready rows --}}
@if($okCount)
<div class="card mb-6">
    <div class="card-header">
        <div class="flex justify-between items-center">
            <h4 class="card-title text-success">Ready to import</h4>
            @if($okCount > 100)<span class="text-xs text-gray-500 dark:text-gray-400">Showing the first 100 of {{ number_format($okCount) }}</span>@endif
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    @foreach(['Row', 'Name', 'Gender', 'Birthday', 'Civil Status', 'Zone', 'Contact No', 'Voter', 'PWD', 'Solo Parent'] as $h)
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400 whitespace-nowrap">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach(array_slice($ready, 0, 100) as $r)
                @php $d = $r['data']; @endphp
                <tr>
                    <td class="px-5 py-2 text-gray-500 dark:text-gray-400">{{ $r['row'] }}</td>
                    <td class="px-5 py-2 text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ $r['name'] }}{{ $d['suffix'] ? ' ' . $d['suffix'] : '' }}</td>
                    <td class="px-5 py-2 text-gray-800 dark:text-gray-200">{{ $d['gender'] === 1 ? 'Male' : 'Female' }}</td>
                    <td class="px-5 py-2 text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ \Carbon\Carbon::parse($d['bday'])->format('M d, Y') }}</td>
                    <td class="px-5 py-2 text-gray-800 dark:text-gray-200">{{ $civil[$d['civil_status']] ?? '' }}</td>
                    <td class="px-5 py-2 text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ $zones[$d['address']] ?? '' }}</td>
                    <td class="px-5 py-2 text-gray-800 dark:text-gray-200">{{ $d['contact'] ?? '—' }}</td>
                    <td class="px-5 py-2 text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ $yn($d['voters']) }}{{ $d['voters'] ? ' · ' . $d['pricinct_no'] : '' }}</td>
                    <td class="px-5 py-2 text-gray-800 dark:text-gray-200">{{ $yn($d['is_pwd']) }}</td>
                    <td class="px-5 py-2 text-gray-800 dark:text-gray-200">{{ $yn($d['is_soloparents']) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- Actions --}}
<div class="card p-5">
    <form method="POST" action="{{ route('citizens.import.run', $token) }}" id="run-form">
        @csrf
        @if($simCount)
        <label class="flex items-start gap-2 mb-4 text-sm text-gray-700 dark:text-gray-300">
            <input type="checkbox" name="include_similar" value="1" id="include-similar" class="form-checkbox rounded text-primary mt-0.5">
            <span>Also import these {{ $simCount }} "maybe already recorded" {{ Str::plural('person', $simCount) }}. They are different people from the ones already in the list.</span>
        </label>
        @endif
        <div class="flex flex-wrap gap-2 justify-end">
            <a href="{{ route('citizens.import.form') }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_arrow_left_line"></i> Upload another file</a>
            <button type="button" id="cancel-btn" class="btn bg-danger/25 text-danger hover:bg-danger hover:text-white"><i class="mgc_close_line"></i> Cancel</button>
            <button type="button" id="run-btn" class="btn bg-primary text-white" {{ $okCount || $simCount ? '' : 'disabled' }}>
                <i class="mgc_file_upload_line me-1"></i> Import <span id="run-count">{{ number_format($okCount) }}</span> {{ $okCount === 1 ? 'person' : 'people' }}
            </button>
        </div>
    </form>
    <form method="POST" action="{{ route('citizens.import.cancel', $token) }}" id="cancel-form" class="hidden">@csrf</form>
</div>
@endsection

@push('inline-scripts')
<script>
(function () {
    const ok = {{ $okCount }}, sim = {{ $simCount }};
    const box = document.getElementById('include-similar');
    const count = () => ok + (box && box.checked ? sim : 0);
    const runBtn = document.getElementById('run-btn');

    if (box) box.addEventListener('change', () => {
        document.getElementById('run-count').textContent = count().toLocaleString();
        runBtn.disabled = count() === 0;
    });
    if (!ok) runBtn.disabled = true;

    runBtn.addEventListener('click', function () {
        const n = count();
        Swal.fire({
            title: 'Import ' + n.toLocaleString() + (n === 1 ? ' person?' : ' people?'),
            text: 'They will be added to the citizens list{{ $approves ? '' : ' as Pending' }}. Rows with problems are skipped.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, import',
            reverseButtons: true,
            didOpen: () => {
                document.querySelector('.swal2-confirm').style.setProperty('background-color', '#727cf5', 'important');
            },
        }).then(r => {
            if (!r.isConfirmed) return;
            runBtn.disabled = true;
            runBtn.innerHTML = '<i class="mgc_loading_line animate-spin me-1"></i> Importing…';
            document.getElementById('run-form').submit();
        });
    });

    document.getElementById('cancel-btn').addEventListener('click', function () {
        Swal.fire({
            title: 'Cancel this import?',
            text: 'The uploaded file is thrown away. Nothing is imported.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, cancel it',
            cancelButtonText: 'Keep checking',
            reverseButtons: true,
            didOpen: () => {
                document.querySelector('.swal2-confirm').style.setProperty('background-color', '#fa5c7c', 'important');
            },
        }).then(r => { if (r.isConfirmed) document.getElementById('cancel-form').submit(); });
    });
})();
</script>
@endpush
