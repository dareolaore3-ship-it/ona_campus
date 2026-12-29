<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Sign in — ' . brand_name())</title>
        @include('layouts.partials.head-meta')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-secondary-900 antialiased">
        <a href="#main-content" class="skip-link">Skip to main content</a>
        <div class="auth-shell flex min-h-screen bg-secondary-50">
            <aside class="auth-visual relative hidden overflow-hidden text-white lg:flex lg:w-[42%] lg:flex-col lg:justify-between lg:p-12 xl:p-16" aria-label="{{ brand_name() }}">
                <a href="{{ route('landing') }}" class="relative rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-300"><x-brand-lockup tone="light" :subtitle="config('brand.tagline')" /></a>
                <div class="relative max-w-md">
                    <p class="mk-eyebrow !text-primary-200">Secure access</p>
                    <h1 class="mt-4 text-3xl font-extrabold leading-tight xl:text-4xl">One account for your institution's academic life.</h1>
                    <ul class="mt-8 space-y-4 text-sm leading-6 text-primary-100">
                        <li class="flex gap-3"><span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-accent-400" aria-hidden="true"></span>Students see their own courses, attendance, results and fees.</li>
                        <li class="flex gap-3"><span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-accent-400" aria-hidden="true"></span>Parents see a child's records only after the student approves.</li>
                        <li class="flex gap-3"><span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-accent-400" aria-hidden="true"></span>Each institution's data is kept separate from every other institution's.</li>
                    </ul>
                </div>
                <p class="relative text-xs text-primary-200">&copy; {{ date('Y') }} {{ brand_name() }} · <a href="{{ route('privacy') }}" class="underline hover:text-white">Privacy</a> · <a href="{{ route('terms') }}" class="underline hover:text-white">Terms</a></p>
            </aside>
            <main id="main-content" class="flex min-h-screen flex-1 flex-col items-center justify-center px-5 py-8 sm:px-8 sm:py-12 lg:px-12 xl:px-20">
                <div class="mb-8 flex w-full max-w-md items-center justify-between lg:hidden">
                    <a href="{{ route('landing') }}"><x-brand-lockup /></a>
                    <span class="text-xs font-semibold uppercase tracking-wider text-secondary-400">Secure access</span>
                </div>
                <div class="w-full max-w-md">{{ $slot ?? '' }}@yield('content')</div>
            </main>
        </div>
    </body>
</html>
