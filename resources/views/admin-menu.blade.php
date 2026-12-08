@extends('layouts.staff')

@section('title', 'Menu Management')
@section('description', 'Add and edit dishes, drinks, prices and photos.')
@section('keywords', 'menu management, staff panel')

@section('page')
    <div class="row g-2 mb-2">
        <div class="col-md-5"><input type="search" class="form-control" id="q"
                placeholder="Search name or category"></div>
        <div class="col-md-3"><select class="form-select" id="fSection">
                <option value="">Food and Bar</option>
                <option value="food">Food</option>
                <option value="bar">Bar</option>
            </select></div>
        <div class="col-md-4 text-md-end"><button class="btn btn-red" data-act="add">+ Add Item</button></div>
    </div>
    <p class="small text-muted" id="count"></p>
    <div class="table-wrap">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Photo</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Available</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="rows"></tbody>
        </table>
    </div>
    <nav class="mt-3" id="pager" aria-label="Menu item pages"></nav>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/admin-menu.js') }}?v=9"></script>
@endpush
