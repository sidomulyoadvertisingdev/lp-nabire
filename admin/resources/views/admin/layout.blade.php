<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ config('landing.brand') }}</title>
    <link rel="stylesheet" href="{{ asset('panel.css') }}">
</head>
<body @auth class="admin-shell" @endauth>
@php
    $store = \App\Support\LandingContent::settings();
    $brand = $store['brand'] ?? config('landing.brand');
    $logo = \App\Support\LandingContent::imageUrl($store['logo'] ?? null);
@endphp
@auth
    <aside class="sidebar" aria-label="Navigasi panel">
        <div class="sidebar-top">
            <a class="wordmark" href="{{ route('campaigns.index') }}">
                @if($logo)
                    <img src="{{ $logo }}" alt="{{ $brand }}">
                @else
                    {{ $brand }}
                @endif
            </a>
            <button class="sidebar-toggle" type="button" aria-controls="admin-navigation" hidden>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                Menu
            </button>
        </div>
        <div class="sidebar-content" id="admin-navigation">
            <nav class="sidebar-nav" aria-label="Menu admin">
                <a class="sidebar-link" href="{{ route('analytics.index') }}" @if(request()->routeIs('analytics.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 4v16h16M8 15v-3m5 3V8m5 7V5"/>
                    </svg>
                    Analisis Iklan
                </a>
                <a class="sidebar-link" href="{{ route('campaigns.index') }}" @if(request()->routeIs('campaigns.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3.5" y="4.5" width="17" height="15" rx="2"/>
                        <path d="M4 9h16M8 13h4M8 16h8"/>
                    </svg>
                    Kampanye
                </a>
                <a class="sidebar-link" href="{{ route('products.index') }}" @if(request()->routeIs('products.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 11V8a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v3M8 13h8m-10 5v2m12-2v2"/>
                        <path d="M6 11a2 2 0 0 1 2 2v1h8v-1a2 2 0 0 1 4 0v4a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-4a2 2 0 0 1 2-2Z"/>
                    </svg>
                    Produk
                </a>
                <a class="sidebar-link" href="{{ route('settings.edit') }}" @if(request()->routeIs('settings.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 6h6m4 0h6M4 12h10m4 0h2M4 18h2m4 0h10"/>
                        <circle cx="12" cy="6" r="2"/>
                        <circle cx="16" cy="12" r="2"/>
                        <circle cx="8" cy="18" r="2"/>
                    </svg>
                    Pengaturan
                </a>
            </nav>
            <form class="sidebar-logout" action="{{ route('logout') }}" method="post">
                @csrf
                <button class="sidebar-link" type="submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5m-1-8h10m-4-4 4 4-4 4"/>
                    </svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>
    <script src="{{ asset('sidebar.js') }}" defer></script>
@else
    <header class="guest-bar">
        <span class="wordmark">
            @if($logo)
                <img src="{{ $logo }}" alt="{{ $brand }}">
            @else
                {{ $brand }}
            @endif
        </span>
    </header>
@endauth
<main class="wrap">
    @if (session('notice')) <p class="notice" role="status">{{ session('notice') }}</p> @endif
    @if ($errors->any())
        <ul class="error" role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    @yield('main')
</main>
</body>
</html>
