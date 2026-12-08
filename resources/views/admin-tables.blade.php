@extends('layouts.staff')

@section('title', 'Tables & QR Codes')
@section('description', 'Manage tables and print their QR codes.')
@section('keywords', 'tables & qr codes, staff panel')
@section('page-attributes')data-page="admin-tables"@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js"></script>
    <script src="{{ asset('assets/js/admin.js') }}?v=8"></script>
@endpush
