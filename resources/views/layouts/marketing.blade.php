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
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-white font-sans text-ink antialiased">
<a href="#main-content" class="skip-link">Skip to main content</a>
<header class="sticky top-0 z-40 border-b border-line bg-white/90 backdrop-blur supports-[backdrop-filter]:bg-white/75" x-data="{ open: false }" @keydown.escape.window="open = false">
    <div class="mk-container flex h-16 items-center justify-between gap-6">
        @hasSection('brand')
            @yield('brand')
        @else
            <a href="{{ route('landing') }}" class="rounded-md"><x-brand-lockup /></a>
        @endif
        <nav class="hidden items-center gap-1 lg:flex" aria-label="Main">
            @hasSection('nav')
                @yield('nav')
            @else
                <a href="{{ route('features') }}" class="mk-nav-link {{ request()->routeIs('features') ? 'active' : '' }}">Product</a>
                <a href="{{ route('pricing') }}" class="mk-nav-link {{ request()->routeIs('pricing') ? 'active' : '' }}">Pricing</a>
                <a href="{{ route('about') }}" class="mk-nav-link {{ request()->routeIs('about') ? 'active' : '' }}">About</a>
                <a href="{{ route('admissions.track') }}" class="mk-nav-link {{ request()->routeIs('admissions.track*') ? 'active' : '' }}">Track an application</a>
                <a href="{{ route('contact') }}" class="mk-nav-link {{ request()->routeIs('contact') ? 'active' : '' }}">Contact</a>
            @endif
        </nav>
        <div class="hidden shrink-0 items-center gap-2 lg:flex [&_a]:whitespace-nowrap">
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary btn-sm">Open dashboard <x-icon name="arrow-right" class="h-4 w-4" /></a>
            @else
                <a href="{{ route('login') }}" class="btn-ghost btn-sm">Sign in</a>
                @hasSection('header_cta')
                    @yield('header_cta')
                @else
                    <a href="{{ route('contact') }}" class="btn-primary btn-sm">Request a demo</a>
                @endif
            @endauth
        </div>
        <button type="button" class="btn-icon btn-ghost lg:hidden" @click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-menu" aria-label="Menu">
            <x-icon name="menu" x-show="!open" /><x-icon name="x" x-show="open" x-cloak />
        </button>
    </div>
    <nav id="mobile-menu" x-show="open" x-cloak x-transition.opacity class="border-t border-line bg-white lg:hidden" aria-label="Mobile">
        <div class="mk-container flex flex-col gap-1 py-4">
            @hasSection('nav')
                @yield('nav')
            @else
                <a href="{{ route('features') }}" class="mk-nav-link">Product</a>
                <a href="{{ route('pricing') }}" class="mk-nav-link">Pricing</a>
                <a href="{{ route('about') }}" class="mk-nav-link">About</a>
                <a href="{{ route('admissions.track') }}" class="mk-nav-link">Track an application</a>
                <a href="{{ route('contact') }}" class="mk-nav-link">Contact</a>
            @endif
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary mt-3">Open dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn-secondary mt-3">Sign in</a>
                <div class="mt-1 grid [&>a]:min-h-10 [&>a]:w-full">
                    @hasSection('header_cta')
                        @yield('header_cta')
                    @else
                        <a href="{{ route('contact') }}" class="btn-primary">Request a demo</a>
                    @endif
                </div>
            @endauth
        </div>
    </nav>
</header>

<main id="main-content" tabindex="-1" class="flex-1">
    @if(session('success'))
        <div class="mk-container pt-6"><div class="alert-success" role="status"><x-icon name="circle-check" class="h-5 w-5 shrink-0" /><span>{{ session('success') }}</span></div></div>
    @endif
    @if(session('error'))
        <div class="mk-container pt-6"><div class="alert-danger" role="alert"><x-icon name="circle-alert" class="h-5 w-5 shrink-0" /><span>{{ session('error') }}</span></div></div>
    @endif
    @yield('content')
</main>
@yield('site_footer')

<footer class="mt-auto bg-navy-950 text-white">
    <div class="mk-container grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div>
            <x-brand-lockup tone="light" />
            <p class="mt-4 max-w-sm text-sm leading-6 text-slate-300">{{ config('brand.tagline') }}. For universities, polytechnics, colleges of education, secondary and primary schools.</p>
        </div>
        <nav aria-label="Product links">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-slate-400">Product</p>
            <ul class="mt-4 space-y-2.5 text-sm" role="list">
                <li><a class="text-slate-200 hover:text-white" href="{{ route('features') }}">Features</a></li>
                <li><a class="text-slate-200 hover:text-white" href="{{ route('pricing') }}">Pricing</a></li>
                <li><a class="text-slate-200 hover:text-white" href="{{ route('login') }}">Sign in</a></li>
            </ul>
        </nav>
        <nav aria-label="Applicants">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-slate-400">Applicants</p>
            <ul class="mt-4 space-y-2.5 text-sm" role="list">
                <li><a class="text-slate-200 hover:text-white" href="{{ route('admissions.track') }}">Track an application</a></li>
                <li><a class="text-slate-200 hover:text-white" href="{{ route('contact') }}">Ask a question</a></li>
            </ul>
        </nav>
        <nav aria-label="Company links">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-slate-400">Company</p>
            <ul class="mt-4 space-y-2.5 text-sm" role="list">
                <li><a class="text-slate-200 hover:text-white" href="{{ route('about') }}">About</a></li>
                <li><a class="text-slate-200 hover:text-white" href="{{ route('contact') }}">Contact</a></li>
                <li><a class="text-slate-200 hover:text-white" href="{{ route('privacy') }}">Privacy notice</a></li>
                <li><a class="text-slate-200 hover:text-white" href="{{ route('terms') }}">Terms of use</a></li>
            </ul>
        </nav>
    </div>
    <div class="border-t border-white/10">
        <div class="mk-container flex flex-col gap-2 py-5 text-xs text-slate-400 sm:flex-row sm:justify-between">
            <span>&copy; {{ date('Y') }} {{ brand_name() }}</span>
            <span>Personal data handled in line with the Nigeria Data Protection Act 2023.</span>
        </div>
    </div>
</footer>
</body>
</html>
