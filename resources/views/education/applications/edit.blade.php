@extends('layouts.vertical', [
    'title'       => 'Edit Beneficiary',
    'tagline'     => $application->studentName() . ' · ' . ($application->program?->name ?? ''),
    'breadcrumbs' => [
        ['label' => 'Education Assistance',       'url' => route('education.dashboard')],
        ['label' => 'Beneficiaries',              'url' => route('education.applications.index')],
        ['label' => $application->studentName(), 'url' => route('education.applications.show', $application)],
        ['label' => 'Edit',                       'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@section('content')
<form method="POST" action="{{ route('education.applications.update', $application) }}" novalidate>
    @csrf @method('PUT')
    @include('education.applications._form')
</form>
@endsection
