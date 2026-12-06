@extends('layouts.vertical', [
    'title'       => 'New Ayuda',
    'tagline'     => 'What is given, to whom, and who qualifies',
    'breadcrumbs' => [
        ['label' => 'Ayuda',     'url' => route('ayuda.index')],
        ['label' => 'New Ayuda', 'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@section('content')
<form method="POST" action="{{ route('ayuda.store') }}" data-ayuda-form novalidate>
    @csrf
    @include('ayuda._form')
</form>
@endsection
