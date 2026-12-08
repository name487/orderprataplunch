@extends('layouts.staff')

@section('title', 'Reports')
@section('description', 'Sales and payment reports.')
@section('keywords', 'reports, staff panel')
@section('page-attributes')data-page="admin-reports"@endsection

@push('scripts')
    <script src="{{ asset('assets/js/admin.js') }}?v=8"></script>
@endpush
