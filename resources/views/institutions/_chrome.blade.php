@section('brand')
    <a href="{{ route('institutions.show', $institution->slug) }}" class="flex min-w-0 items-center gap-3 rounded-md">
        @if($institution->logo)
            <img src="{{ $institution->getLogoUrl() }}" alt="" class="h-9 w-9 rounded-md object-cover" width="36" height="36" loading="eager">
        @else
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md font-display text-base font-semibold text-white" style="background: {{ $institution->brand_color ?: '#2149D8' }}" aria-hidden="true">{{ \Illuminate\Support\Str::of($institution->name)->explode(' ')->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->join('') }}</span>
        @endif
        <span class="min-w-0"><span class="block truncate font-display text-[15px] font-semibold leading-tight">{{ $institution->name }}</span><span class="block truncate text-[11px] text-ink-muted">{{ $institution->typeLabel() }}@if($institution->city) · {{ $institution->city }}@endif</span></span>
    </a>
@endsection
@section('nav')
    @php($links = ['institutions.academics' => $institution->isSchool() ? 'Academics' : 'Academics', 'institutions.admissions' => 'Admissions', 'institutions.news' => 'News', 'institutions.events' => 'Events', 'institutions.campus-life' => 'Campus life', 'institutions.contact' => 'Contact'])
    @foreach($links as $route => $label)
        <a href="{{ route($route, $institution->slug) }}" class="mk-nav-link {{ request()->routeIs($route) || ($route === 'institutions.news' && request()->routeIs('institutions.post')) || ($route === 'institutions.admissions' && request()->routeIs('institutions.apply', 'institutions.programmes')) ? 'active' : '' }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
@endsection
@section('header_cta')
    @if($institution->setting('admissions_open'))<a href="{{ route('institutions.apply', $institution->slug) }}" class="btn-primary btn-sm">Apply now</a>@endif
@endsection
@section('site_footer')
    <section class="border-t border-line bg-paper" aria-label="{{ $institution->name }} links">
        <div class="mk-container grid gap-8 py-12 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="font-display text-lg font-semibold text-ink">{{ $institution->name }}</p>
                @if($institution->tagline)<p class="mt-2 text-sm leading-6 text-ink-muted">{{ $institution->tagline }}</p>@endif
            </div>
            <nav aria-label="Study"><p class="site-foot-h">Study</p><ul class="site-foot-list" role="list">
                <li><a href="{{ route('institutions.academics', $institution->slug) }}">Faculties & departments</a></li>
                <li><a href="{{ route('institutions.programmes', $institution->slug) }}">Programmes</a></li>
                <li><a href="{{ route('institutions.admissions', $institution->slug) }}">Admissions</a></li>
                <li><a href="{{ route('admissions.track') }}">Track an application</a></li>
            </ul></nav>
            <nav aria-label="Campus"><p class="site-foot-h">Campus</p><ul class="site-foot-list" role="list">
                <li><a href="{{ route('institutions.news', $institution->slug) }}">News & announcements</a></li>
                <li><a href="{{ route('institutions.events', $institution->slug) }}">Events</a></li>
                <li><a href="{{ route('institutions.campus-life', $institution->slug) }}">Campus life</a></li>
                <li><a href="{{ route('institutions.gallery', $institution->slug) }}">Gallery</a></li>
                <li><a href="{{ route('institutions.alumni', $institution->slug) }}">Alumni</a></li>
            </ul></nav>
            <div><p class="site-foot-h">Contact</p>
                <address class="mt-3 space-y-1.5 text-sm not-italic text-ink-soft">
                    @if($institution->address)<p>{{ collect([$institution->address, $institution->city, $institution->state])->filter()->join(', ') }}</p>@endif
                    @if($institution->phone)<p><a class="hover:text-primary-700" href="tel:{{ preg_replace('/[^0-9+]/', '', $institution->phone) }}">{{ $institution->phone }}</a></p>@endif
                    @if($institution->email)<p><a class="hover:text-primary-700" href="mailto:{{ $institution->email }}">{{ $institution->email }}</a></p>@endif
                    <p><a class="link" href="{{ route('institutions.contact', $institution->slug) }}">Send an enquiry</a></p>
                </address>
            </div>
        </div>
    </section>
@endsection
