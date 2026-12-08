@extends('layouts.staff')

@section('title', 'Categories')
@section('description', 'Add, rename and reorder menu categories.')
@section('keywords', 'categories, staff panel')
@section('page-attributes')data-page="admin-categories"@endsection

@push('scripts')
    <script src="{{ asset('assets/js/admin.js') }}?v=8"></script>
@endpush
