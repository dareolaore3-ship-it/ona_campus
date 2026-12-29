<x-guest-layout>
    <x-auth-heading eyebrow="Account recovery" title="Reset your password" lead="Enter the email address on your account and we'll send you a link to choose a new password. The link expires after 60 minutes." />
    <x-auth-session-status class="mb-6" :status="session('status')" />
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="email" autocapitalize="none" spellcheck="false" />
            <x-input-error :messages="$errors->get('email')" />
        </div>
        <button type="submit" class="btn-primary btn-lg w-full"><x-icon name="mail" class="h-4 w-4" /> Email me a reset link</button>
    </form>
    <p class="mt-6 text-sm text-ink-muted">Only have a student or staff ID? Ask your institution's registry to confirm the email on your record.</p>
    <p class="mt-8 border-t border-line pt-6 text-sm"><a href="{{ route('login') }}" class="link inline-flex items-center gap-1"><x-icon name="chevron-left" class="h-4 w-4" /> Back to sign in</a></p>
</x-guest-layout>
