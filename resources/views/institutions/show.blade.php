@extends('layouts.marketing')
@section('title', $institution->name . ' — ' . brand_name())
@section('meta_description', $institution->tagline ?: ($institution->typeLabel() . ' on ' . brand_name()))
@include('institutions._chrome')

@section('content')
@php($school = $institution->isSchool())
<section class="relative overflow-hidden border-b border-line">
    <div class="mk-pattern pointer-events-none absolute inset-0 opacity-70" aria-hidden="true"></div>
    <div class="mk-container relative grid gap-12 py-16 sm:py-24 lg:grid-cols-[1.2fr_.8fr] lg:items-end">
        <div class="motion-stagger">
            <p class="mk-eyebrow">{{ $institution->typeLabel() }}@if($institution->city) · {{ $institution->city }}@endif @if($institution->state), {{ $institution->state }}@endif</p>
            <h1 class="mk-h1 mt-6">{{ $institution->name }}</h1>
            @if($institution->tagline)<p class="mk-lead">{{ $institution->tagline }}</p>@endif
            <div class="mt-9 flex flex-wrap gap-3">
                @if($admissionsOpen)
                    <a href="{{ route('institutions.apply', $institution->slug) }}" class="btn-primary btn-lg">Apply for admission <x-icon name="arrow-right" class="h-4 w-4" /></a>
                @endif
                <a href="{{ route('institutions.programmes', $institution->slug) }}" class="{{ $admissionsOpen ? 'btn-secondary' : 'btn-primary' }} btn-lg">Explore {{ $school ? 'classes & subjects' : 'programmes' }}</a>
                <a href="{{ route('login') }}" class="btn-ghost btn-lg">Student, staff and parent sign in</a>
            </div>
        </div>
        <aside class="reveal rounded-xl border border-line bg-white/90 p-6 backdrop-blur" aria-label="Admissions status">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-ink-muted">Admissions</p>
            @if($admissionsOpen)
                <p class="mt-2 font-display text-2xl font-semibold">Applications are open</p>
                <p class="mt-2 text-sm text-ink-muted">{{ $programmes->where('admissions_open', true)->count() }} {{ \Illuminate\Support\Str::plural('programme', $programmes->where('admissions_open', true)->count()) }} accepting applications.</p>
                <a href="{{ route('institutions.apply', $institution->slug) }}" class="link mt-4 inline-flex text-sm">Start an application</a>
            @else
                <p class="mt-2 font-display text-2xl font-semibold">Not accepting online applications right now</p>
                <p class="mt-2 text-sm text-ink-muted">Send an enquiry below and the institution will reply.</p>
            @endif
            <div class="mk-rule my-5"></div>
            <a href="{{ route('admissions.track') }}" class="flex items-center justify-between text-sm font-medium hover:text-primary-700">Already applied? Track your application <x-icon name="arrow-right" class="h-4 w-4" /></a>
        </aside>
    </div>
</section>

@if($institution->description)
<section class="mk-section">
    <div class="mk-container grid gap-10 lg:grid-cols-[.7fr_1.3fr]">
        <div class="reveal"><p class="mk-eyebrow">About</p><h2 class="mk-h2 mt-4">Why {{ $institution->code ?: 'study here' }}</h2></div>
        <p class="reveal whitespace-pre-line text-[1.0625rem] leading-8 text-ink-soft">{{ $institution->description }}</p>
    </div>
</section>
@endif

@if($programmes->isNotEmpty() || $faculties->isNotEmpty())
<section class="mk-section border-y border-line bg-white">
    <div class="mk-container">
        <div class="flex flex-wrap items-end justify-between gap-6"><div><p class="mk-eyebrow">Study with us</p><h2 class="mk-h2 mt-4">{{ $school ? 'Classes and subjects' : 'Programmes' }}</h2></div><a href="{{ route('institutions.programmes', $institution->slug) }}" class="btn-secondary">All {{ $programmes->count() }} {{ $school ? 'options' : 'programmes' }} <x-icon name="arrow-right" class="h-4 w-4" /></a></div>
        @if($faculties->isNotEmpty())
            <div class="mt-8 flex flex-wrap gap-2">@foreach($faculties as $faculty)<span class="badge-secondary !px-3 !py-1">{{ $faculty->name }} · {{ $faculty->departments_count }} {{ \Illuminate\Support\Str::plural('department', $faculty->departments_count) }}</span>@endforeach</div>
        @endif
        <ul class="mt-10 grid gap-px overflow-hidden rounded-xl border border-line bg-line sm:grid-cols-2 lg:grid-cols-3" role="list">
            @foreach($programmes->take(6) as $programme)
                <li class="reveal bg-white p-6">
                    <div class="flex items-start justify-between gap-3"><span class="mk-index">{{ $programme->code }}</span>@if($programme->admissions_open && $admissionsOpen)<span class="badge-accent">Admitting</span>@endif</div>
                    <h3 class="mt-6 font-display text-xl font-semibold">{{ $programme->name }}</h3>
                    <p class="mt-1 text-sm text-ink-muted">{{ collect([$programme->award, $programme->duration_years . ' ' . \Illuminate\Support\Str::plural('year', $programme->duration_years), $programme->department?->name])->filter()->join(' · ') }}</p>
                    @if($programme->description)<p class="mt-3 text-sm leading-6 text-ink-soft">{{ \Illuminate\Support\Str::limit($programme->description, 140) }}</p>@endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
@elseif($departments->isNotEmpty())
<section class="mk-section border-y border-line bg-white">
    <div class="mk-container"><p class="mk-eyebrow">Academics</p><h2 class="mk-h2 mt-4">{{ $school ? 'Sections' : 'Departments' }}</h2>
        <ul class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-3" role="list">@foreach($departments as $department)<li class="card p-5"><span class="font-semibold">{{ $department->name }}</span>@if($department->code)<span class="text-ink-muted"> · {{ $department->code }}</span>@endif</li>@endforeach</ul></div>
</section>
@endif

<section class="mk-section">
    <div class="mk-container grid gap-12 lg:grid-cols-2">
        <div>
            <p class="mk-eyebrow">On campus</p>
            <h2 class="mk-h2 mt-4">Upcoming public events</h2>
            <div class="mt-8 space-y-3">
                @forelse($events as $event)
                    <article class="reveal card flex gap-5 p-5">
                        <div class="flex w-14 shrink-0 flex-col items-center rounded-md border border-line bg-paper py-2" aria-hidden="true"><span class="text-[11px] font-semibold uppercase text-accent-600">{{ $event->starts_at->format('M') }}</span><span class="font-display text-2xl font-semibold leading-none">{{ $event->starts_at->format('d') }}</span></div>
                        <div><h3 class="font-semibold">{{ $event->title }}</h3><p class="mt-1 text-sm text-ink-muted"><time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->starts_at->format('l j F Y, g:i a') }}</time>@if($event->venue) · {{ $event->venue }}@endif</p>@if($event->description)<p class="mt-2 text-sm leading-6 text-ink-soft">{{ \Illuminate\Support\Str::limit($event->description, 280) }}</p>@endif</div>
                    </article>
                @empty
                    <p class="text-sm text-ink-muted">No public events are scheduled right now.</p>
                @endforelse
            </div>
        </div>
        <div class="space-y-12">
            @if($news->isNotEmpty())
            <div>
                <p class="mk-eyebrow">News</p>
                <h2 class="mk-h2 mt-4">Announcements</h2>
                <ul class="mt-8 divide-y divide-line border-y border-line" role="list">
                    @foreach($news as $item)<li class="reveal py-5"><p class="text-xs text-ink-muted">{{ ($item->publish_at ?? $item->created_at)->format('j F Y') }}</p><h3 class="mt-1 font-display text-lg font-semibold">{{ $item->title }}</h3><p class="mt-1 text-sm leading-6 text-ink-soft">{{ \Illuminate\Support\Str::limit(strip_tags($item->content), 220) }}</p></li>@endforeach
                </ul>
            </div>
            @endif
            @if($calendar->isNotEmpty())
            <div>
                <p class="mk-eyebrow">Calendar</p>
                <h2 class="mk-h2 mt-4">Key dates</h2>
                <ul class="mt-8 space-y-3" role="list">@foreach($calendar as $date)<li class="flex items-baseline justify-between gap-4 border-b border-line pb-3 text-sm"><span class="font-medium">{{ $date->title }}</span><time class="shrink-0 tabular-nums text-ink-muted" datetime="{{ $date->starts_on->toDateString() }}">{{ $date->starts_on->format('j M Y') }}</time></li>@endforeach</ul>
            </div>
            @endif
            @if($alumniCount > 0)
            <a href="{{ route('institutions.alumni', $institution->slug) }}" class="card card-hover flex items-center justify-between p-6"><span><span class="block text-[11px] font-semibold uppercase tracking-[0.18em] text-accent-600">Alumni</span><span class="mt-1 block font-display text-xl font-semibold">Meet graduates who chose to be listed</span></span><x-icon name="arrow-right" class="h-5 w-5" /></a>
            @endif
        </div>
    </div>
</section>

<section id="contact" class="mk-section border-t border-line bg-white" aria-labelledby="contact-heading">
    <div class="mk-container grid gap-12 lg:grid-cols-[.8fr_1.2fr]">
        <div>
            <p class="mk-eyebrow">Get in touch</p>
            <h2 id="contact-heading" class="mk-h2 mt-4">Questions about admissions, fees or visits?</h2>
            <dl class="mt-8 space-y-4 text-sm">
                @if($institution->address)<div class="flex gap-3"><x-icon name="map-pin" class="h-5 w-5 shrink-0 text-primary-700" /><div><dt class="sr-only">Address</dt><dd>{{ collect([$institution->address, $institution->city, $institution->state])->filter()->join(', ') }}</dd></div></div>@endif
                @if($institution->phone)<div class="flex gap-3"><x-icon name="phone" class="h-5 w-5 shrink-0 text-primary-700" /><div><dt class="sr-only">Phone</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $institution->phone) }}" class="link">{{ $institution->phone }}</a></dd></div></div>@endif
                @if($institution->email)<div class="flex gap-3"><x-icon name="mail" class="h-5 w-5 shrink-0 text-primary-700" /><div><dt class="sr-only">Email</dt><dd><a href="mailto:{{ $institution->email }}" class="link">{{ $institution->email }}</a></dd></div></div>@endif
                @if($institution->website)<div class="flex gap-3"><x-icon name="globe" class="h-5 w-5 shrink-0 text-primary-700" /><div><dt class="sr-only">Website</dt><dd><a href="{{ $institution->website }}" class="link" rel="noopener nofollow" target="_blank">Official website</a></dd></div></div>@endif
            </dl>
        </div>
        <form method="POST" action="{{ route('institutions.enquire', $institution->slug) }}" class="card grid gap-4 p-6 sm:grid-cols-2">
            @csrf
            <div><label class="form-label" for="enq-name">Name</label><input id="enq-name" name="name" value="{{ old('name') }}" class="form-input" required maxlength="120" autocomplete="name">@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="enq-email">Email</label><input id="enq-email" type="email" name="email" value="{{ old('email') }}" class="form-input" required autocomplete="email">@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-2"><label class="form-label" for="enq-subject">Subject</label><input id="enq-subject" name="subject" value="{{ old('subject') }}" class="form-input" required maxlength="200">@error('subject')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-2"><label class="form-label" for="enq-message">Message</label><textarea id="enq-message" name="message" rows="5" class="form-input" required maxlength="5000">{{ old('message') }}</textarea>@error('message')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div class="hidden" aria-hidden="true"><label for="enq-website">Leave empty</label><input id="enq-website" name="website" tabindex="-1" autocomplete="off"></div>
            <div class="flex flex-wrap items-center justify-between gap-3 sm:col-span-2"><p class="text-xs text-ink-muted">Sent to {{ $institution->name }}. See the <a href="{{ route('privacy') }}" class="underline">privacy notice</a>.</p><button type="submit" class="btn-primary">Send enquiry <x-icon name="send" class="h-4 w-4" /></button></div>
        </form>
    </div>
</section>
@endsection
