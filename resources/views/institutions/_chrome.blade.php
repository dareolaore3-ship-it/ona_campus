@section('brand')
    <a href="{{ route('institutions.show', $institution->slug) }}" class="flex min-w-0 items-center gap-3 rounded-md">
        @if($institution->logo)
            <img src="{{ $institution->getLogoUrl() }}" alt="" class="h-9 w-9 rounded-md object-cover" width="36" height="36" loading="eager">
        @else
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md font-display text-base font-semibold text-white" style="background: {{ $institution->brand_color ?: '#0F5C4F' }}" aria-hidden="true">{{ \Illuminate\Support\Str::of($institution->name)->explode(' ')->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->join('') }}</span>
        @endif
        <span class="min-w-0"><span class="block truncate font-display text-[15px] font-semibold leading-tight">{{ $institution->name }}</span><span class="block truncate text-[11px] text-ink-muted">{{ $institution->typeLabel() }}@if($institution->city) · {{ $institution->city }}@endif</span></span>
    </a>
@endsection
@section('nav')
    <a href="{{ route('institutions.show', $institution->slug) }}" class="mk-nav-link {{ request()->routeIs('institutions.show') ? 'active' : '' }}">Overview</a>
    <a href="{{ route('institutions.programmes', $institution->slug) }}" class="mk-nav-link {{ request()->routeIs('institutions.programmes') ? 'active' : '' }}">Programmes</a>
    <a href="{{ route('institutions.apply', $institution->slug) }}" class="mk-nav-link {{ request()->routeIs('institutions.apply') ? 'active' : '' }}">Admissions</a>
    <a href="{{ route('institutions.alumni', $institution->slug) }}" class="mk-nav-link {{ request()->routeIs('institutions.alumni') ? 'active' : '' }}">Alumni</a>
    <a href="{{ route('institutions.show', $institution->slug) }}#contact" class="mk-nav-link">Contact</a>
@endsection
@section('header_cta')
    @if($institution->setting('admissions_open'))<a href="{{ route('institutions.apply', $institution->slug) }}" class="btn-primary btn-sm">Apply now</a>@endif
@endsection
