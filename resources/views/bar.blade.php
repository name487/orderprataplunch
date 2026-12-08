@extends('layouts.staff')

@section('title', 'Bar Display')
@section('description', 'Drink orders confirmed by the waiter, by preparation status.')
@section('keywords', 'bar display, staff panel')
@section('page-attributes')data-station="bar" class="kds"@endsection

@section('page')
    <div class="row g-3" id="board"></div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/station.js') }}?v=8"></script>
@endpush
