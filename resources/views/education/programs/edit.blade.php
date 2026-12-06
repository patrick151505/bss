@extends('layouts.vertical', [
    'title'       => 'Edit Program',
    'tagline'     => $program->name,
    'breadcrumbs' => [
        ['label' => 'Education Assistance', 'url' => route('education.dashboard')],
        ['label' => 'Programs',             'url' => route('education.programs.index')],
        ['label' => $program->name,         'url' => route('education.programs.show', $program)],
        ['label' => 'Edit',                 'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@section('content')
<form method="POST" action="{{ route('education.programs.update', $program) }}">
    @csrf @method('PUT')
    @include('education.programs._form')
</form>
@endsection
