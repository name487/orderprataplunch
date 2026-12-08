@extends('layouts.staff')

@section('title', 'Staff')
@section('description', 'Manage staff accounts and roles.')
@section('keywords', 'staff, staff panel')
@section('page-attributes')data-page="admin-staff"@endsection

@push('scripts')
    <script src="{{ asset('assets/js/admin.js') }}?v=8"></script>
@endpush
