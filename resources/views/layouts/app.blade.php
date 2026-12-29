<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', institution_name())</title>
        @include('layouts.partials.head-meta')
        @auth<meta name="robots" content="noindex">@endauth

        <!-- Scripts -->
        <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <a href="#main-content" class="skip-link">Skip to main content</a>
        <div class="app-shell">
            @auth
                @include('layouts.partials.sidebar')
                @include('layouts.partials.topbar')
            @endauth
            <main id="main-content" tabindex="-1" class="page-content @auth lg:pl-[16.5rem] @endauth">
                <div class="page-inner">
                    @if(session('success'))
                        <div class="alert alert-success mb-6" role="status"><x-icon name="circle-check" class="h-5 w-5 shrink-0" /><span>{{ session('success') }}</span></div>
                    @endif
                    @if(session('info'))
                        <div class="alert alert-info mb-6" role="status"><x-icon name="info" class="h-5 w-5 shrink-0" /><span>{{ session('info') }}</span></div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger mb-6" role="alert"><x-icon name="circle-alert" class="h-5 w-5 shrink-0" /><span>{{ session('error') }}</span></div>
                    @endif
                    @if($errors->any())
                        <div class="alert alert-danger mb-6" role="alert"><x-icon name="circle-alert" class="h-5 w-5 shrink-0" /><div><p class="font-semibold">Please review the highlighted fields.</p><ul class="mt-1 list-disc pl-5 text-xs">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
                    @endif
                    @yield('content')
                </div>
                @if(!request()->routeIs('landing'))
                    @include('layouts.partials.footer')
                @endif
            </main>
        </div>
    </body>
</html>
