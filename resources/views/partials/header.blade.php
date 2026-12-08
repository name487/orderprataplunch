{{-- Common header of every page. Staff pages also get the sidebar and open <main>, closed in the footer. --}}
@php($user ??= null)
<header class="site-header">
    <div class="site-inner">
        <a class="site-brand" href="{{ $user ? '#' : route('home') }}"><img src="{{ asset('assets/img/logo.png') }}"
                alt="Pratap Lunch Home" class="logo"></a>
        <div class="site-right">
            @if ($user)
                <span class="small">{{ $user['name'] }} · {{ ucfirst($user['role']) }}</span>
                <button class="btn btn-sm btn-outline-light" data-act="logout">Logout</button>
            @elseif (request()->routeIs('menu'))
                <span class="table-chip" id="tableChip">Select table</span>
                <button class="btn btn-sm btn-outline-light" data-act="orders"><i class="bi bi-receipt"></i> <span
                        class="d-none d-sm-inline">My Orders</span></button>
            @else
                <nav class="site-nav">
                    <a href="{{ route('home') }}" @class(['active' => request()->routeIs('home')])>Home</a>
                    <a href="{{ route('menu') }}" @class(['active' => request()->routeIs('menu')])>Menu</a>
                    <a href="{{ route('login') }}" @class(['active' => request()->routeIs('login')])>Staff Login</a>
                </nav>
            @endif
        </div>
    </div>
</header>
@if ($user)
    <div class="d-flex shell">
        <nav class="sidebar">
            @foreach ($sidebar as $name => [$icon, $label])
                <a href="{{ route('staff', $name) }}" @class(['active' => $name === $staffPage])><i
                        class="bi bi-{{ $icon }}"></i>{{ $label }}</a>
            @endforeach
        </nav>
        <main class="main">
            <h1 class="h4 mb-3">@yield('title')</h1>
@endif
