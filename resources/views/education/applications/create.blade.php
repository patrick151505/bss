@extends('layouts.vertical', [
    'title'       => 'Add Beneficiary',
    'tagline'     => 'Add a student to an Education Assistance program',
    'breadcrumbs' => [
        ['label' => 'Education Assistance', 'url' => route('education.dashboard')],
        ['label' => 'Beneficiaries',        'url' => route('education.applications.index')],
        ['label' => 'Add',                  'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@section('content')
@if(session('success'))
<div class="mb-4 p-4 rounded-lg bg-success/10 border border-success/30 flex gap-3">
    <i class="mgc_check_circle_line text-success text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-success font-medium">{{ session('success') }} Ready for the next student.</p>
</div>
@endif

<form method="POST" action="{{ route('education.applications.store') }}" novalidate>
    @csrf
    @include('education.applications._form')
</form>
@endsection
