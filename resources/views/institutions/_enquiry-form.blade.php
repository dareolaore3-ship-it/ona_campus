<form method="POST" action="{{ route('institutions.enquire', $institution->slug) }}" class="card grid gap-4 p-6 sm:grid-cols-2">
    @csrf
    <div><label class="form-label" for="enq-name">Name</label><input id="enq-name" name="name" value="{{ old('name') }}" class="form-input" required maxlength="120" autocomplete="name">@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
    <div><label class="form-label" for="enq-email">Email</label><input id="enq-email" type="email" name="email" value="{{ old('email') }}" class="form-input" required autocomplete="email">@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
    <div class="sm:col-span-2"><label class="form-label" for="enq-subject">Subject</label><input id="enq-subject" name="subject" value="{{ old('subject', $subject ?? '') }}" class="form-input" required maxlength="200">@error('subject')<p class="form-error">{{ $message }}</p>@enderror</div>
    <div class="sm:col-span-2"><label class="form-label" for="enq-message">Message</label><textarea id="enq-message" name="message" rows="5" class="form-input" required maxlength="5000">{{ old('message') }}</textarea>@error('message')<p class="form-error">{{ $message }}</p>@enderror</div>
    <div class="hidden" aria-hidden="true"><label for="enq-website">Leave empty</label><input id="enq-website" name="website" tabindex="-1" autocomplete="off"></div>
    <div class="flex flex-wrap items-center justify-between gap-3 sm:col-span-2"><p class="text-xs text-ink-muted">Sent to {{ $institution->name }}'s enquiries desk. See the <a href="{{ route('privacy') }}" class="underline">privacy notice</a>.</p><button type="submit" class="btn-primary">Send enquiry <x-icon name="send" class="h-4 w-4" /></button></div>
</form>
