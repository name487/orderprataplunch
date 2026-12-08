@extends('layouts.staff')

@section('title', 'Dashboard')
@section('description', "Today's sales, orders and open tables.")
@section('keywords', 'dashboard, staff panel')
@section('page-attributes')data-page="admin"@endsection

@push('scripts')
    <script src="{{ asset('assets/js/admin.js') }}?v=8"></script>
@endpush
