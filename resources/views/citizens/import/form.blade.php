@extends('layouts.vertical', [
    'title'         => 'Import Citizens',
    'sub_title'     => 'Citizens',
    'sub_title_url' => route('citizens.index'),
    'tagline'       => 'Add many residents at once from a spreadsheet (CSV file).',
    'mode'          => $mode ?? '',
    'demo'          => $demo ?? '',
])

@section('content')

@if(session('success'))
<div class="mb-4 p-4 rounded-lg bg-success/10 border border-success/30 flex gap-3">
    <i class="mgc_check_circle_line text-success text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-success font-medium">{{ session('success') }}</p>
</div>
@endif

@if($errors->any())
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30 flex gap-3">
    <i class="mgc_alert_line text-danger text-xl mt-0.5 shrink-0"></i>
    <div class="text-sm text-danger font-medium">
        @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
    </div>
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- Steps + upload --}}
    <div class="lg:col-span-1 space-y-6">
        <div class="card p-6">
            <h4 class="card-title mb-4">How to import</h4>
            <ol class="space-y-4 text-sm text-gray-700 dark:text-gray-300">
                <li class="flex gap-3">
                    <span class="w-6 h-6 rounded-full bg-primary/10 text-primary text-xs font-bold flex items-center justify-center shrink-0">1</span>
                    <div>
                        <p class="font-medium text-gray-800 dark:text-gray-100">Download the template</p>
                        <a href="{{ route('citizens.import.template') }}" class="btn btn-sm bg-primary text-white mt-2">
                            <i class="mgc_download_2_line me-1"></i> Download template (CSV)
                        </a>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="w-6 h-6 rounded-full bg-primary/10 text-primary text-xs font-bold flex items-center justify-center shrink-0">2</span>
                    <div>
                        <p class="font-medium text-gray-800 dark:text-gray-100">Fill it in Excel or Google Sheets</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">One person per row. Keep the first row as it is. Delete the sample row (Juan Dela Cruz) or leave it, it is skipped.</p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="w-6 h-6 rounded-full bg-primary/10 text-primary text-xs font-bold flex items-center justify-center shrink-0">3</span>
                    <div>
                        <p class="font-medium text-gray-800 dark:text-gray-100">Save as CSV and upload</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Excel: File → Save As → <b>CSV UTF-8 (Comma delimited)</b>. Google Sheets: File → Download → CSV.</p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="w-6 h-6 rounded-full bg-primary/10 text-primary text-xs font-bold flex items-center justify-center shrink-0">4</span>
                    <div>
                        <p class="font-medium text-gray-800 dark:text-gray-100">Check, then import</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Every row is checked first. Nothing is saved until you press Import.</p>
                    </div>
                </li>
            </ol>
        </div>

        <div class="card p-6">
            <h4 class="card-title mb-4">Upload the file</h4>
            <form method="POST" action="{{ route('citizens.import.upload') }}" enctype="multipart/form-data" id="import-form">
                @csrf
                <label for="import-file"
                       class="flex flex-col items-center justify-center gap-2 p-6 rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-600 cursor-pointer hover:border-primary text-center">
                    <i class="mgc_file_upload_line text-4xl text-primary"></i>
                    <span id="import-file-name" class="text-sm text-gray-600 dark:text-gray-300">Choose a CSV file</span>
                    <span class="text-xs text-gray-400">Up to {{ number_format($maxRows) }} people, 5 MB</span>
                </label>
                <input type="file" name="file" id="import-file" accept=".csv,text/csv" class="hidden" required>
                <button type="submit" id="import-submit" class="btn bg-primary text-white w-full mt-4">
                    <i class="mgc_file_check_line me-1"></i> Check the file
                </button>
            </form>
        </div>

        <div class="card p-6 text-sm text-gray-600 dark:text-gray-300 space-y-2">
            <p class="flex gap-2"><i class="mgc_information_line text-info shrink-0 mt-0.5"></i>
                Imported people are saved as <b>{{ $approves ? 'Approved' : 'Pending' }}</b>{{ $approves ? '' : ' (an approver must approve them)' }}.</p>
            <p class="flex gap-2"><i class="mgc_information_line text-info shrink-0 mt-0.5"></i>
                Households are not imported. After importing, add people to households from the Households page.</p>
            <p class="flex gap-2"><i class="mgc_information_line text-info shrink-0 mt-0.5"></i>
                Photos are not imported. Add them later on each citizen's page{{ $photoRequired ? ' (a photo is required in Settings → Citizen Fields, but the import does not ask for it)' : '' }}.</p>
            <p class="flex gap-2"><i class="mgc_information_line text-info shrink-0 mt-0.5"></i>
                People already in the system (same name and birthday) are skipped.</p>
        </div>
    </div>

    {{-- Column guide --}}
    <div class="lg:col-span-2 space-y-6">
        <div class="card">
            <div class="card-header">
                <div class="flex justify-between items-center">
                    <h4 class="card-title">Columns in the template</h4>
                    <span class="text-xs text-gray-500 dark:text-gray-400"><span class="text-danger font-bold">*</span> = required</span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="table min-w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Column</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">What to type</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($columns as $col)
                        <tr>
                            <td class="px-5 py-2 text-gray-800 dark:text-gray-200 whitespace-nowrap font-medium">
                                {{ $col['label'] }}@if($col['required'])<span class="text-danger font-bold"> *</span>@endif
                            </td>
                            <td class="px-5 py-2 text-gray-600 dark:text-gray-300">
                                @if($col['label'] === 'Civil Status')
                                    One of: {{ $civilStatuses->implode(', ') }}
                                @else
                                    {{ $col['hint'] ?: '—' }}
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card p-6">
            <h4 class="card-title mb-1">Zone names to use</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">Type the zone exactly like this (capitals don't matter). Some zones also need Block, Lot, Street or Phase.</p>
            <div class="flex flex-wrap gap-2">
                @foreach($zones as $z)
                    <span class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-primary/10 text-primary">
                        {{ $z->description }}
                        @if(trim((string) $z->rules_required) !== '')
                            <span class="text-[10px] text-gray-500 dark:text-gray-400">(needs {{ collect(explode(',', $z->rules_required))->map(fn ($f) => ['blk' => 'Block', 'lot' => 'Lot', 'street' => 'Street', 'phase' => 'Phase', 'no' => 'House No'][trim($f)] ?? trim($f))->filter()->implode(', ') }})</span>
                        @endif
                    </span>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('inline-scripts')
<script>
document.getElementById('import-file').addEventListener('change', function () {
    document.getElementById('import-file-name').textContent = this.files[0] ? this.files[0].name : 'Choose a CSV file';
});
document.getElementById('import-form').addEventListener('submit', function () {
    const b = document.getElementById('import-submit');
    b.disabled = true;
    b.innerHTML = '<i class="mgc_loading_line animate-spin me-1"></i> Checking…';
});
</script>
@endpush
