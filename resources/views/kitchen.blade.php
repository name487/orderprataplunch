@extends('layouts.staff')

@section('title', 'Kitchen Display')
@section('description', 'Food orders confirmed by the waiter, by preparation status.')
@section('keywords', 'kitchen display, staff panel')
@section('page-attributes')data-station="kitchen" class="kds"@endsection

@section('page')
    <div class="row g-3" id="board"></div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/station.js') }}?v=8"></script>
@endpush
