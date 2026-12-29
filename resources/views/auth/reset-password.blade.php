<x-guest-layout>
    <x-auth-heading eyebrow="Account recovery" title="Choose a new password" lead="Use at least 8 characters. A short phrase is easier to remember and harder to guess." />
    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autocomplete="email" autocapitalize="none" spellcheck="false" />
            <x-input-error :messages="$errors->get('email')" />
        </div>
        <div>
            <x-input-label for="password" :value="__('New password')" />
            <x-text-input id="password" type="password" name="password" required autofocus autocomplete="new-password" minlength="8" />
            <x-input-error :messages="$errors->get('password')" />
        </div>
        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm new password')" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>
        <button type="submit" class="btn-primary btn-lg w-full">Save new password</button>
    </form>
    <p class="mt-8 border-t border-line pt-6 text-sm"><a href="{{ route('login') }}" class="link inline-flex items-center gap-1"><x-icon name="chevron-left" class="h-4 w-4" /> Back to sign in</a></p>
</x-guest-layout>
