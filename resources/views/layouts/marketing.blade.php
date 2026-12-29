<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', brand_name() . ' — ' . config('brand.tagline'))</title>
    @include('layouts.partials.head-meta')
    <meta property="og:title" content="@yield('title', brand_name())">
    <meta property="og:description" content="@yield('meta_description', config('brand.tagline'))">
    <meta property="og:type" content="website">
    <link rel="canonical" href="{{ url()->current() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans text-secondary-900 antialiased">
<a href="#main-content" class="skip-link">Skip to main content</a>
<header class="sticky top-0 z-40 border-b border-secondary-200 bg-white" x-data="{ open: false }">
    <div class="mk-container flex h-16 items-center justify-between">
        <a href="{{ route('landing') }}" class="rounded-lg focus-visible:ring-2 focus-visible:ring-primary-500"><x-brand-lockup /></a>
        <nav class="hidden items-center gap-1 md:flex" aria-label="Main">
            <a href="{{ route('features') }}" class="mk-nav-link {{ request()->routeIs('features') ? 'active' : '' }}">Product</a>
            <a href="{{ route('pricing') }}" class="mk-nav-link {{ request()->routeIs('pricing') ? 'active' : '' }}">Pricing</a>
            <a href="{{ route('about') }}" class="mk-nav-link {{ request()->routeIs('about') ? 'active' : '' }}">About</a>
            <a href="{{ route('contact') }}" class="mk-nav-link {{ request()->routeIs('contact') ? 'active' : '' }}">Contact</a>
        </nav>
        <div class="hidden items-center gap-2 md:flex">
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary btn-sm">Open dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn-ghost btn-sm">Sign in</a>
                <a href="{{ route('contact') }}" class="btn-primary btn-sm">Request a demo</a>
            @endauth
        </div>
        <button type="button" class="rounded-lg p-2 text-secondary-600 hover:bg-secondary-100 md:hidden" @click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-menu" aria-label="Menu">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </div>
    <nav id="mobile-menu" x-show="open" x-cloak class="border-t border-secondary-200 bg-white md:hidden" aria-label="Mobile">
        <div class="mk-container flex flex-col gap-1 py-3">
            <a href="{{ route('features') }}" class="mk-nav-link">Product</a>
            <a href="{{ route('pricing') }}" class="mk-nav-link">Pricing</a>
            <a href="{{ route('about') }}" class="mk-nav-link">About</a>
            <a href="{{ route('contact') }}" class="mk-nav-link">Contact</a>
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary mt-2">Open dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn-secondary mt-2">Sign in</a>
                <a href="{{ route('contact') }}" class="btn-primary">Request a demo</a>
            @endauth
        </div>
    </nav>
</header>

<main id="main-content">
    @if(session('success'))
        <div class="mk-container pt-6"><div class="alert-success" role="status">{{ session('success') }}</div></div>
    @endif
    @if(session('error'))
        <div class="mk-container pt-6"><div class="alert-danger" role="alert">{{ session('error') }}</div></div>
    @endif
    @yield('content')
</main>

<footer class="border-t border-secondary-200 bg-secondary-50">
    <div class="mk-container grid gap-8 py-10 sm:grid-cols-2 lg:grid-cols-4">
        <div class="lg:col-span-2">
            <x-brand-lockup />
            <p class="mt-3 max-w-sm text-sm leading-6 text-secondary-600">{{ config('brand.tagline') }}. Built for universities, polytechnics, colleges of education and schools.</p>
        </div>
        <nav aria-label="Product links">
            <p class="text-xs font-bold uppercase tracking-wider text-secondary-500">Product</p>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a class="text-secondary-700 hover:text-primary-700" href="{{ route('features') }}">Features</a></li>
                <li><a class="text-secondary-700 hover:text-primary-700" href="{{ route('pricing') }}">Pricing</a></li>
                <li><a class="text-secondary-700 hover:text-primary-700" href="{{ route('login') }}">Sign in</a></li>
            </ul>
        </nav>
        <nav aria-label="Company links">
            <p class="text-xs font-bold uppercase tracking-wider text-secondary-500">Company</p>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a class="text-secondary-700 hover:text-primary-700" href="{{ route('about') }}">About</a></li>
                <li><a class="text-secondary-700 hover:text-primary-700" href="{{ route('contact') }}">Contact</a></li>
                <li><a class="text-secondary-700 hover:text-primary-700" href="{{ route('privacy') }}">Privacy notice</a></li>
                <li><a class="text-secondary-700 hover:text-primary-700" href="{{ route('terms') }}">Terms of use</a></li>
            </ul>
        </nav>
    </div>
    <div class="border-t border-secondary-200 py-4 text-center text-xs text-secondary-500">&copy; {{ date('Y') }} {{ brand_name() }}</div>
</footer>
</body>
</html>
