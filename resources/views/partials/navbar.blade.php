<aside class="sidebar">
    <a class="sidebar-brand" href="{{ auth()->user()->role === 'admin' ? route('dashboard') : route('orders.index') }}" aria-label="Kyata Art Studio, Beranda">
        <img src="{{ asset('images/kyata-logo.png') }}" alt="Kyata Art Studio">
    </a>
    <p class="sidebar-heading">MENU UTAMA</p>
    <nav class="sidebar-nav" aria-label="Navigasi utama">
        @if (auth()->user()->role === 'admin')
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/>
                </svg>
                Dashboard
            </a>
        @endif
        <details class="sidebar-stock" {{ request()->routeIs('products.*', 'categories.*', 'materials.*') ? 'open' : '' }}>
            <summary>
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m3 7 9-4 9 4-9 5-9-5Z"/><path d="M3 7v10l9 4 9-4V7M12 12v9"/>
                </svg>
                Stock
                <span class="sidebar-chevron" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 4v15m0 0 6-6m-6 6-6-6"/>
                    </svg>
                </span>
            </summary>
            <div class="sidebar-subnav">
                <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*', 'categories.*') ? 'active' : '' }}" @if (request()->routeIs('products.*', 'categories.*')) aria-current="page" @endif>Produk Jual</a>
                @if (auth()->user()->role === 'admin')
                    <a href="{{ route('materials.index') }}" class="{{ request()->routeIs('materials.*') ? 'active' : '' }}" @if (request()->routeIs('materials.*')) aria-current="page" @endif>Bahan Baku</a>
                @endif
            </div>
        </details>
        <a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.*') ? 'active' : '' }}">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
            Pelanggan
        </a>
        <a href="{{ route('orders.index') }}" class="{{ request()->routeIs('orders.index', 'orders.create', 'orders.show') ? 'active' : '' }}">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5V3h6v1.5M9 10h6M9 14h6M9 18h3"/>
            </svg>
            Order
        </a>
        @if (auth()->user()->role === 'admin')
            <a href="{{ route('orders.report') }}" class="{{ request()->routeIs('orders.report') ? 'active' : '' }}">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 3v18h18"/><path d="M18 17V9M13 17V5M8 17v-3"/>
                </svg>
                Laporan
            </a>
        @endif
    </nav>
    <div class="sidebar-account">
        <div class="account-name">{{ auth()->user()->name }}<span class="account-role">{{ ucfirst(auth()->user()->role) }}</span></div>
        <a class="sidebar-profile {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.show') }}">Profil</a>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="sidebar-logout">Keluar</button>
        </form>
    </div>
</aside>
@php
    $isAdmin = auth()->user()->role === 'admin';
    $isStockActive = request()->routeIs('products.*', 'categories.*', 'materials.*');
    $isOrderActive = request()->routeIs('orders.*') && ! request()->routeIs('orders.report*');
@endphp
<nav class="mobile-bottom-nav" aria-label="Navigasi bawah">
    @if ($isAdmin)
        <a class="mobile-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/>
            </svg>
            Dashboard
        </a>
    @endif
    <a class="mobile-nav-link {{ $isOrderActive ? 'active' : '' }}" href="{{ route('orders.index') }}" @if ($isOrderActive) aria-current="page" @endif>
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5V3h6v1.5M9 10h6M9 14h6M9 18h3"/>
        </svg>
        Order
    </a>
    <div class="mobile-stock-item">
        <button class="mobile-stock-trigger {{ $isStockActive ? 'active' : '' }}" id="mobile-stock-trigger" type="button" aria-expanded="false" aria-controls="mobile-stock-menu">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m3 7 9-4 9 4-9 5-9-5Z"/><path d="M3 7v10l9 4 9-4V7M12 12v9"/>
            </svg>
            Stock
        </button>
        <div class="mobile-stock-menu" id="mobile-stock-menu" aria-hidden="true">
            <p class="mobile-stock-menu-title">Pilih menu stock</p>
            <a class="mobile-stock-option {{ request()->routeIs('products.*', 'categories.*') ? 'active' : '' }}" href="{{ route('products.index') }}">
                <span>Produk Jual<small>Produk siap dijual</small></span>
                <span aria-hidden="true">&rarr;</span>
            </a>
            @if ($isAdmin)
                <a class="mobile-stock-option {{ request()->routeIs('materials.*') ? 'active' : '' }}" href="{{ route('materials.index') }}">
                    <span>Bahan Baku<small>Stok dan riwayat mutasi</small></span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            @endif
        </div>
    </div>
    <a class="mobile-nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}" href="{{ route('customers.index') }}" @if (request()->routeIs('customers.*')) aria-current="page" @endif>
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
        Pelanggan
    </a>
    @if ($isAdmin)
        <a class="mobile-nav-link {{ request()->routeIs('orders.report*') ? 'active' : '' }}" href="{{ route('orders.report') }}" @if (request()->routeIs('orders.report*')) aria-current="page" @endif>
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 3v18h18"/><path d="M18 17V9M13 17V5M8 17v-3"/>
            </svg>
            Laporan
        </a>
    @endif
</nav>