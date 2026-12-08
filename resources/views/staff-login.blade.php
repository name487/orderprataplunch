{{-- One sign-in page per role (admin, manager, waiter, kitchen, bar). $role comes from the route. --}}
@extends('layouts.app')

@section('title', ucfirst($role).' Login')
@section('description', 'Sign in page for Pratap Lunch Home '.$role.' staff.')
@section('keywords', $role.' login')
@section('body-attributes')data-area="public" data-role="{{ $role }}"@endsection

@section('content')
    <div class="container login-wrap">
        <div class="card w-100" style="max-width:400px">
            <form class="card-body p-4" id="login">
                <h1 class="h4 mb-3">{{ ucfirst($role) }} Login</h1>
                <input class="form-control mb-2" id="u" placeholder="Username" autocomplete="username" required>
                <input class="form-control mb-3" id="p" type="password" placeholder="Password"
                    autocomplete="current-password" required>
                <button class="btn btn-red w-100">Sign in</button>
                <p class="small text-muted mt-3 mb-0"><a href="{{ route('login') }}">Other staff logins</a></p>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/store.js') }}?v=8"></script>
    <script src="{{ asset('assets/js/ui.js') }}?v=8"></script>
    <script src="{{ asset('assets/js/login.js') }}?v=8"></script>
@endpush
