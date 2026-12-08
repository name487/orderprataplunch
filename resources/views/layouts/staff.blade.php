{{-- Staff pages: the controller has already checked the sign-in and passes $user, $staffPage and $sidebar. --}}
@extends('layouts.app')

@section('body-attributes')data-area="staff" @yield('page-attributes') data-user-role="{{ $user['role'] }}"@endsection

@section('content')
    <div id="page">
        @hasSection('page')
            @yield('page')
        @else
            <p class="text-muted">Loading…</p>
        @endif
    </div>
@endsection

@prepend('scripts')
    <script src="{{ asset('assets/js/store.js') }}?v=8"></script>
    <script src="{{ asset('assets/js/ui.js') }}?v=8"></script>
@endprepend
