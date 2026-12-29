@extends('layouts.marketing')
@section('title', $institution->name . ' — ' . brand_name())
@section('meta_description', $institution->tagline ?: ($institution->typeLabel() . ' on ' . brand_name()))

@section('content')
<section class="border-b border-secondary-200 bg-secondary-50">
    <div class="mk-container py-12 sm:py-16">
        <p class="mk-eyebrow">{{ $institution->typeLabel() }}@if($institution->city) · {{ $institution->city }}@endif @if($institution->state), {{ $institution->state }}@endif</p>
        <h1 class="mk-h1 mt-3">{{ $institution->name }}</h1>
        @if($institution->tagline)<p class="mk-lead">{{ $institution->tagline }}</p>@endif
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('login') }}" class="btn-primary">Student, staff and parent sign in</a>
            @if($institution->website)<a href="{{ $institution->website }}" class="btn-secondary" rel="noopener nofollow" target="_blank">Official website</a>@endif
        </div>
    </div>
</section>

<div class="mk-container grid gap-10 py-12 lg:grid-cols-[1.3fr_.7fr]">
    <div class="space-y-10">
        @if($institution->description)
            <section aria-labelledby="about-heading"><h2 id="about-heading" class="mk-h2">About</h2><p class="mt-3 whitespace-pre-line text-sm leading-7 text-secondary-700">{{ $institution->description }}</p></section>
        @endif

        <section aria-labelledby="events-heading">
            <h2 id="events-heading" class="mk-h2">Upcoming public events</h2>
            <div class="mt-4 space-y-3">
                @forelse($events as $event)
                    <article class="mk-feature flex gap-4">
                        <div class="flex w-14 shrink-0 flex-col items-center rounded-lg bg-primary-50 py-2 text-primary-800" aria-hidden="true"><span class="text-[11px] font-bold uppercase">{{ $event->starts_at->format('M') }}</span><span class="text-xl font-extrabold leading-none">{{ $event->starts_at->format('d') }}</span></div>
                        <div><h3 class="font-bold">{{ $event->title }}</h3><p class="mt-1 text-sm text-secondary-600"><time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->starts_at->format('l j F Y, g:i a') }}</time>@if($event->venue) · {{ $event->venue }}@endif</p>@if($event->description)<p class="mt-2 text-sm leading-6 text-secondary-700">{{ \Illuminate\Support\Str::limit($event->description, 280) }}</p>@endif</div>
                    </article>
                @empty
                    <p class="text-sm text-secondary-500">No public events are scheduled right now.</p>
                @endforelse
            </div>
        </section>

        @if($departments->isNotEmpty())
            <section aria-labelledby="departments-heading">
                <h2 id="departments-heading" class="mk-h2">{{ $institution->isSchool() ? 'Sections' : 'Departments' }}</h2>
                <ul class="mt-4 grid gap-2 sm:grid-cols-2">@foreach($departments as $department)<li class="rounded-lg border border-secondary-200 px-4 py-3 text-sm"><span class="font-semibold">{{ $department->name }}</span>@if($department->code)<span class="text-secondary-500"> · {{ $department->code }}</span>@endif</li>@endforeach</ul>
            </section>
        @endif
    </div>

    <aside class="space-y-6">
        <section class="card p-5" aria-labelledby="contact-heading">
            <h2 id="contact-heading" class="text-base font-bold">Contact</h2>
            <dl class="mt-3 space-y-2 text-sm">
                @if($institution->address)<div><dt class="text-secondary-500">Address</dt><dd>{{ $institution->address }}</dd></div>@endif
                @if($institution->phone)<div><dt class="text-secondary-500">Phone</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $institution->phone) }}" class="text-primary-700 underline">{{ $institution->phone }}</a></dd></div>@endif
                @if($institution->email)<div><dt class="text-secondary-500">Email</dt><dd><a href="mailto:{{ $institution->email }}" class="text-primary-700 underline">{{ $institution->email }}</a></dd></div>@endif
            </dl>
        </section>
        <section class="card p-5" aria-labelledby="enquiry-heading">
            <h2 id="enquiry-heading" class="text-base font-bold">Send an enquiry</h2>
            <form method="POST" action="{{ route('institutions.enquire', $institution->slug) }}" class="mt-4 space-y-3">
                @csrf
                <div><label class="form-label" for="enq-name">Name</label><input id="enq-name" name="name" value="{{ old('name') }}" class="form-input w-full" required maxlength="120">@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="enq-email">Email</label><input id="enq-email" type="email" name="email" value="{{ old('email') }}" class="form-input w-full" required>@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="enq-subject">Subject</label><input id="enq-subject" name="subject" value="{{ old('subject') }}" class="form-input w-full" required maxlength="200">@error('subject')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="enq-message">Message</label><textarea id="enq-message" name="message" rows="4" class="form-input w-full" required maxlength="5000">{{ old('message') }}</textarea>@error('message')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div class="hidden" aria-hidden="true"><label for="enq-website">Leave empty</label><input id="enq-website" name="website" tabindex="-1" autocomplete="off"></div>
                <button type="submit" class="btn-primary w-full">Send</button>
                <p class="text-xs text-secondary-500">Sent to {{ $institution->name }}. See the <a href="{{ route('privacy') }}" class="underline">privacy notice</a>.</p>
            </form>
        </section>
    </aside>
</div>
@endsection
