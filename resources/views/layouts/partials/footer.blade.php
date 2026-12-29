<footer class="border-t border-secondary-200 px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex flex-col items-center justify-between gap-4 text-sm text-secondary-500 sm:flex-row">
        <p>&copy; {{ date('Y') }} {{ institution_name() }} · Powered by {{ brand_name() }}</p>
        <nav class="flex items-center gap-6" aria-label="Footer">
            <a href="{{ route('privacy') }}" class="hover:text-primary-700">Privacy</a>
            <a href="{{ route('terms') }}" class="hover:text-primary-700">Terms</a>
            @auth<a href="{{ route('profile.export') }}" class="hover:text-primary-700">Download my data</a>@endauth
            <a href="{{ route('contact') }}" class="hover:text-primary-700">Support</a>
        </nav>
    </div>
</footer>
