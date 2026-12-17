{{-- Full-page lock screen: where a page opened while the session is locked lands. --}}
@extends('layouts.auth', ['title' => 'Screen locked', 'hideLogo' => true])

@section('card')
    @include('auth._unlock-card', ['lockUser' => auth()->user(), 'lockHasPin' => (bool) $pinDevice])
@endsection

@push('auth-scripts')
    @include('layouts.shared/idle-lock', ['lockPage' => true])
@endpush
