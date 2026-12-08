@extends('layouts.app')

@section('title', 'Staff Login')
@section('description', 'Choose your staff login: admin, manager, waiter, kitchen or bar.')
@section('keywords', 'staff login')
@section('body-attributes')data-area="public"@endsection

@section('content')
    <div class="container login-wrap">
        <div class="card w-100" style="max-width:400px">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Staff Login</h1>
                <div class="d-grid gap-2">
                    @foreach (['admin', 'manager', 'waiter', 'kitchen', 'bar'] as $role)
                        <a class="btn btn-outline-teal py-2" href="{{ route('staff.login', $role) }}">{{ ucfirst($role) }} login</a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
