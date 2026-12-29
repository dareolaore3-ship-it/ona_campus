@extends('layouts.marketing')
@section('title', 'Contact — ' . brand_name())

@section('content')
<section class="mk-section">
    <div class="mk-container grid gap-10 lg:grid-cols-[.8fr_1.2fr]">
        <div>
            <p class="mk-eyebrow">Contact</p>
            <h1 class="mk-h1 mt-3">Talk to us</h1>
            <p class="mk-lead">Ask for a demo, a quote or help with your account. If you are a student or parent with a question about your records, please contact your institution directly — they control your data.</p>
            <p class="mt-6 text-sm text-secondary-600">We use what you send only to reply to you. See our <a href="{{ route('privacy') }}" class="font-semibold text-primary-700 underline">privacy notice</a>.</p>
        </div>
        <form method="POST" action="{{ route('contact.send') }}" class="card space-y-5 p-6 sm:p-8" novalidate>
            @csrf
            @if($errors->any())<div class="alert-danger" role="alert">Please check the highlighted fields.</div>@endif
            <div class="grid gap-5 sm:grid-cols-2">
                <div><label for="name" class="form-label">Your name</label><input id="name" type="text" name="name" value="{{ old('name') }}" class="form-input w-full" required maxlength="120" autocomplete="name">@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label for="email" class="form-label">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" class="form-input w-full" required autocomplete="email">@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
            </div>
            <div><label for="organisation" class="form-label">Institution or organisation <span class="font-normal text-secondary-400">(optional)</span></label><input id="organisation" type="text" name="organisation" value="{{ old('organisation') }}" class="form-input w-full" maxlength="200" autocomplete="organization"></div>
            <div><label for="subject" class="form-label">Subject</label><input id="subject" type="text" name="subject" value="{{ old('subject') }}" class="form-input w-full" required maxlength="200">@error('subject')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label for="message" class="form-label">Message</label><textarea id="message" name="message" rows="6" class="form-input w-full" required maxlength="5000">{{ old('message') }}</textarea>@error('message')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div class="hidden" aria-hidden="true"><label for="website">Leave this field empty</label><input id="website" type="text" name="website" tabindex="-1" autocomplete="off"></div>
            <button type="submit" class="btn-primary w-full sm:w-auto">Send message</button>
        </form>
    </div>
</section>
@endsection
