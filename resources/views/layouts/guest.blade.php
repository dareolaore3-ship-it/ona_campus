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
    <body class="bg-white font-sans text-ink antialiased">
        <a href="#main-content" class="skip-link">Skip to main content</a>
        <div class="flex min-h-screen">
            <aside class="relative isolate hidden overflow-hidden bg-navy-950 text-white lg:flex lg:w-[44%] lg:flex-col lg:justify-between lg:p-12 xl:p-14" aria-label="About {{ brand_name() }}">
                <img src="{{ asset('images/campus/library-unn.jpg') }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover opacity-40" width="1600" height="1200">
                <div class="absolute inset-0 -z-10 bg-gradient-to-t from-navy-950 via-navy-950/85 to-navy-950/60" aria-hidden="true"></div>
                <a href="{{ route('landing') }}" class="relative w-fit rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-300"><x-brand-lockup tone="light" :subtitle="config('brand.tagline')" /></a>
                <div class="relative max-w-md">
                    <p class="mk-eyebrow-light">Secure access</p>
                    <p class="mt-4 font-display text-[2.125rem] font-semibold leading-[1.08] xl:text-[2.5rem]">One account for your institution's academic life.</p>
                    <ul class="mt-8 space-y-4 text-sm leading-6 text-slate-200" role="list">
                        <li class="flex gap-3"><x-icon name="graduation-cap" class="mt-0.5 h-4 w-4 shrink-0 text-accent-300" />Students see their own courses, timetable, attendance, results and fees.</li>
                        <li class="flex gap-3"><x-icon name="heart-handshake" class="mt-0.5 h-4 w-4 shrink-0 text-accent-300" />Parents see a child's records only after the institution verifies the relationship.</li>
                        <li class="flex gap-3"><x-icon name="shield-check" class="mt-0.5 h-4 w-4 shrink-0 text-accent-300" />Each institution's data is kept separate from every other institution's.</li>
                    </ul>
                </div>
                <p class="relative text-xs text-slate-400">&copy; {{ date('Y') }} {{ brand_name() }} · <a href="{{ route('privacy') }}" class="underline underline-offset-2 hover:text-white">Privacy</a> · <a href="{{ route('terms') }}" class="underline underline-offset-2 hover:text-white">Terms</a> · Photo: Udeagbala, CC BY-SA 4.0</p>
            </aside>
            <main id="main-content" class="flex min-h-screen flex-1 flex-col px-5 py-6 sm:px-8 sm:py-10 lg:items-center lg:justify-center lg:px-12 xl:px-20">
                <div class="mb-10 flex w-full max-w-md items-center justify-between self-center lg:hidden">
                    <a href="{{ route('landing') }}" class="rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"><x-brand-lockup /></a>
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-ink-muted"><x-icon name="lock" class="h-3.5 w-3.5" /> Secure access</span>
                </div>
                <div class="w-full max-w-md self-center motion-enter">{{ $slot ?? '' }}@yield('content')</div>
                <p class="mt-auto pt-10 text-center text-xs text-ink-muted lg:hidden"><a href="{{ route('privacy') }}" class="underline underline-offset-2">Privacy</a> · <a href="{{ route('terms') }}" class="underline underline-offset-2">Terms</a></p>
            </main>
        </div>
    </body>
</html>
