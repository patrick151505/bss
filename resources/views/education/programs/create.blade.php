@extends('layouts.vertical', [
    'title'       => 'New Program',
    'tagline'     => 'Amount per release, slots, levels and the requirements students must submit',
    'breadcrumbs' => [
        ['label' => 'Education Assistance', 'url' => route('education.dashboard')],
        ['label' => 'Programs',             'url' => route('education.programs.index')],
        ['label' => 'New Program',          'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@section('content')
<form method="POST" action="{{ route('education.programs.store') }}">
    @csrf
    @include('education.programs._form')
</form>
@endsection
