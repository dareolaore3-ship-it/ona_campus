@extends('layouts.marketing')
@section('title', 'Alumni · ' . $institution->name)
@include('institutions._chrome')
@section('content')
<section class="border-b border-line"><div class="mk-container py-14 sm:py-20">
    <p class="mk-eyebrow">{{ $institution->name }}</p>
    <h1 class="mk-h1 mt-5 !text-5xl sm:!text-6xl">Alumni</h1>
    <p class="mk-lead">Graduates who chose to share where their path has taken them. Only people who opted in are listed, and only the details they chose.</p>
</div></section>
<section class="mk-section pt-10"><div class="mk-container">
    <form method="GET" class="mb-8 flex max-w-xs gap-2"><label for="year" class="sr-only">Graduation year</label><input id="year" name="year" type="number" value="{{ request('year') }}" class="form-input" placeholder="Graduation year"><button class="btn-secondary">Filter</button></form>
    <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" role="list">
        @forelse($profiles as $profile)
            <li class="card p-6">
                <div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-primary-50 font-display text-lg font-semibold text-primary-800" aria-hidden="true">{{ mb_substr($profile->user->name, 0, 1) }}</span><div><p class="font-semibold">{{ $profile->user->name }}</p><p class="text-xs text-ink-muted">{{ collect([$profile->programme_name, $profile->graduation_year ? 'Class of ' . $profile->graduation_year : null])->filter()->join(' · ') }}</p></div></div>
                @if($profile->current_role || $profile->organisation)<p class="mt-4 text-sm font-medium">{{ collect([$profile->current_role, $profile->organisation])->filter()->join(', ') }}</p>@endif
                @if($profile->city)<p class="text-xs text-ink-muted">{{ $profile->city }}</p>@endif
                @if($profile->bio)<p class="mt-3 text-sm leading-6 text-ink-soft">{{ $profile->bio }}</p>@endif
            </li>
        @empty
            <li class="sm:col-span-2 lg:col-span-3"><x-empty title="No alumni listed yet" icon="graduation-cap">Graduates can add themselves from their account.</x-empty></li>
        @endforelse
    </ul>
    <div class="mt-8">{{ $profiles->links() }}</div>
</div></section>
@endsection
