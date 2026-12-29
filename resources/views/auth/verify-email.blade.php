<x-guest-layout>
    <x-auth-heading eyebrow="One more step" title="Check your email" lead="We sent a verification link to {{ auth()->user()?->email }}. Open it on this device to activate your account." />
    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mb-6" status="A new verification link is on its way. It can take a few minutes; check your spam folder too." />
    @endif
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn-primary w-full sm:w-auto"><x-icon name="send" class="h-4 w-4" /> Resend the link</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-ghost w-full sm:w-auto">Sign out</button>
        </form>
    </div>
</x-guest-layout>
