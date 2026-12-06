@extends('layouts.vertical', [
    'title'       => 'Edit Ayuda',
    'tagline'     => $ayuda->name,
    'breadcrumbs' => [
        ['label' => 'Ayuda',      'url' => route('ayuda.index')],
        ['label' => $ayuda->name, 'url' => route('ayuda.show', $ayuda)],
        ['label' => 'Edit',       'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@section('content')
<form method="POST" action="{{ route('ayuda.update', $ayuda) }}" data-ayuda-form novalidate>
    @csrf @method('PUT')
    @include('ayuda._form')
</form>
@endsection
