@extends('layouts.app')

@section('title', 'Seafood Restaurant & Bar in Fort, Mumbai')
@section('description', 'Mangalorean seafood in Fort, Mumbai since 1961. Fresh fish, prawns, crab, lobster and biryani at Pratap Lunch Home, a fine dine and resto bar.')
@section('keywords', 'Pratap Lunch Home, seafood restaurant Fort Mumbai, Mangalorean food, resto bar Fort')
@section('robots', 'index, follow')
@section('body-attributes')data-area="public"@endsection

@push('meta')
    @include('partials.restaurant-schema', [
        'title' => 'Seafood Restaurant & Bar in Fort, Mumbai | Pratap Lunch Home',
        'description' => 'Mangalorean seafood in Fort, Mumbai since 1961. Fresh fish, prawns, crab, lobster and biryani at Pratap Lunch Home, a fine dine and resto bar.',
        'url' => route('home'),
        'schemaPage' => 'WebPage',
    ])
@endpush

@section('content')
    <div class="hero">
        <div class="container">
            <img src="{{ asset('assets/img/logo.png') }}" alt="Pratap Lunch Home" class="logo mb-3" />
            <p class="text-gold fw-semibold mb-1">
                ESTABLISHED 1961 · FORT, MUMBAI
            </p>
            <h1>Mangalorean Seafood, Fresh from the Coast</h1>
            <p class="lead">Fine dine &amp; resto bar</p>
            <a href="{{ route('menu') }}" class="btn btn-red btn-lg m-1">View Menu</a>
            <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg m-1">Staff Login</a>
        </div>
    </div>
    <section class="container py-5">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card dish">
                    <img src="{{ asset('assets/img/bombil.jpg') }}" class="photo" alt="Bombil fry" />
                    <div class="card-body">
                        <h3 class="h5">Fresh Fish</h3>
                        <p class="mb-0">Bombil, pomfret, surmai, rawas and bangda.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card dish">
                    <img src="{{ asset('assets/img/lobster-2.jpg') }}" class="photo" alt="Lobster chilly roast" />
                    <div class="card-body">
                        <h3 class="h5">Lobster, Crab &amp; Prawns</h3>
                        <p class="mb-0">Gassi, ghee roast, tandoori and chilly roast.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card dish">
                    <img src="{{ asset('assets/img/biryani-2.jpg') }}" class="photo" alt="Sea food biryani" />
                    <div class="card-body">
                        <h3 class="h5">Biryani &amp; Rice</h3>
                        <p class="mb-0">Seafood biryani and pot rice.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
