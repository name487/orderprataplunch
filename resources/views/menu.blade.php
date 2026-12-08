@extends('layouts.app')

@section('title', 'Digital Food & Bar Menu')
@section('description', 'Browse the food and bar menu of Pratap Lunch Home, Fort, Mumbai, and order from your table by scanning the QR code.')
@section('keywords', 'Pratap Lunch Home menu, seafood menu Mumbai, bar menu Fort, QR ordering')
@section('robots', 'index, follow')
@section('body-attributes')data-area="public" class="has-cartbar"@endsection

@push('meta')
    @include('partials.restaurant-schema', [
        'title' => 'Digital Food & Bar Menu | Pratap Lunch Home',
        'description' => 'Browse the food and bar menu of Pratap Lunch Home, Fort, Mumbai, and order from your table by scanning the QR code.',
        'url' => route('menu'),
        'schemaPage' => 'Menu',
    ])
@endpush

@section('content')
    <div class="welcome text-center">
        <div class="container">
            <p class="text-gold mb-1 small fw-semibold">SINCE 1961</p>
            <h1 class="h2">Welcome to Pratap Lunch Home</h1>
            <p class="mb-0">Coastal seafood, cooked fresh for your table.</p>
        </div>
    </div>
    <div class="container pb-4">
        <div id="notice"></div>
        <div class="menu-switch my-3">
            <button data-act="section" data-id="food" class="active"><i class="bi bi-egg-fried"></i> Food Menu</button>
            <button data-act="section" data-id="bar"><i class="bi bi-cup-straw"></i> Bar &amp; Beverages</button>
        </div>
        <input type="search" class="form-control search" id="search" placeholder="Search the menu…"
            aria-label="Search the menu">
        <div class="form-check form-switch mt-2" id="vegWrap"><input class="form-check-input" type="checkbox"
                id="vegOnly"><label class="form-check-label" for="vegOnly">Veg only</label></div>
        <div class="cats" id="cats"></div>
        <div id="barNote"></div>
        <div id="list">
            <p class="text-center py-5">Loading the menu…</p>
        </div>
        {{-- Popular Dishes and Chef's Special sliders, after all the categories --}}
        <div id="featured" class="mt-4"></div>
        <noscript>
            <p class="alert alert-warning">Please turn on JavaScript to see the menu and order.</p>
        </noscript>
    </div>
    <button class="btn btn-gold help-fab" data-act="help" aria-label="Call waiter and assistance"><i
            class="bi bi-bell"></i></button>
    <button class="btn btn-red cartbar d-none" id="cartBar" data-act="cart"></button>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/store.js') }}?v=8"></script>
    <script src="{{ asset('assets/js/ui.js') }}?v=8"></script>
    <script src="{{ asset('assets/js/menu.js') }}?v=8"></script>
@endpush
