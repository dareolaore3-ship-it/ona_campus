<footer class="no-print border-t border-line bg-white px-4 py-5 sm:px-6 lg:px-10">
    <div class="mx-auto flex max-w-[1360px] flex-col items-center justify-between gap-3 text-xs text-ink-muted sm:flex-row">
        <p>&copy; {{ date('Y') }} {{ institution_name() }} · Powered by {{ brand_name() }}</p>
        <nav class="flex flex-wrap items-center gap-5" aria-label="Footer">
            <a href="{{ route('privacy') }}" class="hover:text-primary-700">Privacy</a>
            <a href="{{ route('terms') }}" class="hover:text-primary-700">Terms</a>
            @auth<a href="{{ route('profile.export') }}" class="hover:text-primary-700">Download my data</a>@endauth
            @auth @if(Route::has('support.index') && auth()->user()->university_id)<a href="{{ route('support.index') }}" class="hover:text-primary-700">Help &amp; support</a>@else<a href="{{ route('contact') }}" class="hover:text-primary-700">Support</a>@endif @else<a href="{{ route('contact') }}" class="hover:text-primary-700">Support</a>@endauth
        </nav>
    </div>
</footer>
