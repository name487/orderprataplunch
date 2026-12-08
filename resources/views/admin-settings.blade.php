@extends('layouts.staff')

@section('title', 'Settings')
@section('description', 'Taxes, payment methods and ordering rules.')
@section('keywords', 'settings, staff panel')
@section('page-attributes')data-page="admin-settings"@endsection

@push('scripts')
    <script src="{{ asset('assets/js/admin.js') }}?v=8"></script>
@endpush
