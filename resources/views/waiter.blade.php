@extends('layouts.staff')

@section('title', 'Waiter Dashboard')
@section('description', 'Approve table orders, answer guest requests and settle bills.')
@section('keywords', 'waiter dashboard, staff panel')

@section('page')
    <div class="row g-2 mb-3" id="requests"></div>
    <div class="d-flex flex-wrap gap-2 mb-3" id="sessions"></div>
    <div class="btn-group mb-3">
        <button class="btn btn-sm btn-outline-teal active" data-act="filter" data-id="active">Active</button>
        <button class="btn btn-sm btn-outline-teal" data-act="filter" data-id="pending">Pending</button>
        <button class="btn btn-sm btn-outline-teal" data-act="filter" data-id="served">Served</button>
        <button class="btn btn-sm btn-outline-teal" data-act="filter" data-id="all">All</button>
    </div>
    <div class="row g-3" id="orders"></div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/waiter.js') }}?v=8"></script>
@endpush
