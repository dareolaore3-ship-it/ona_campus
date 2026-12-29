@extends('layouts.marketing')
@section('title', 'Track your application · ' . brand_name())
@section('content')
<section class="mk-section">
<div class="mk-container grid gap-12 lg:grid-cols-[.9fr_1.1fr]">
    <div>
        <p class="mk-eyebrow">Admissions</p>
        <h1 class="mk-h1 mt-5 !text-5xl">Track your application</h1>
        <p class="mk-lead">Enter the reference number you received and the email you applied with.</p>
        <form method="POST" action="{{ route('admissions.track.lookup') }}" class="card mt-8 space-y-4 p-6">
            @csrf
            <div><label class="form-label" for="reference">Reference number</label><input id="reference" name="reference" value="{{ old('reference', $reference) }}" class="form-input font-mono uppercase" required maxlength="30" placeholder="APP-XXXX-XXXXXX">@error('reference')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" class="form-input" required autocomplete="email"></div>
            <button class="btn-primary w-full">Check status</button>
        </form>
    </div>
    <div aria-live="polite">
        @if($application)
            <section class="card overflow-hidden">
                <div class="border-b border-line bg-ink px-6 py-5 text-white">
                    <p class="text-xs text-white/60">{{ $institution?->name }}</p>
                    <p class="mt-1 font-display text-2xl font-semibold">{{ \App\Models\AdmissionApplication::STATUSES[$application->status] ?? $application->status }}</p>
                    <p class="mt-1 text-sm text-white/70">{{ $application->programme?->name }} · {{ $application->reference }}</p>
                </div>
                <div class="p-6">
                    @if($letterUrl)
                        <a href="{{ $letterUrl }}" class="btn-accent mb-6"><x-icon name="download" class="h-4 w-4" /> Download admission letter</a>
                        <p class="-mt-4 mb-6 text-xs text-ink-muted">This download link expires in 30 minutes. Track again for a fresh link.</p>
                    @endif
                    <ol class="relative space-y-5 border-l border-line pl-6" role="list">
                        @foreach($application->statusChanges as $change)
                            <li><span class="absolute -left-[5px] mt-1.5 h-2.5 w-2.5 rounded-full {{ $loop->first ? 'bg-accent-500' : 'bg-line' }}" aria-hidden="true"></span>
                                <p class="font-medium">{{ \App\Models\AdmissionApplication::STATUSES[$change->to_status] ?? $change->to_status }}</p>
                                <p class="text-xs text-ink-muted">{{ $change->created_at->format('j F Y, g:i a') }}</p></li>
                        @endforeach
                    </ol>
                    @if($application->status === 'enrolled')<p class="mt-6 text-sm">Your student account has been created. Use the password set-up link sent to your email, then <a href="{{ route('login') }}" class="link">sign in</a>.</p>@endif
                </div>
            </section>
        @else
            <div class="mk-pattern flex h-full min-h-[18rem] items-center justify-center rounded-xl border border-dashed border-line p-8 text-center text-sm text-ink-muted">Your application's progress will appear here.</div>
        @endif
    </div>
</div>
</section>
@endsection
