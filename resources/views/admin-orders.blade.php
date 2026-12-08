@extends('layouts.staff')

@section('title', 'Orders')
@section('description', 'Search order history and cancel orders.')
@section('keywords', 'orders, staff panel')
@section('page-attributes')data-page="admin-orders"@endsection

@push('scripts')
    <script src="{{ asset('assets/js/admin.js') }}?v=8"></script>
@endpush
