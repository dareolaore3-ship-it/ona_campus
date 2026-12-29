<x-guest-layout>
    <div class="mb-8"><p class="text-xs font-bold uppercase tracking-[.2em] text-primary-700">Account recovery</p><h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-slate-900">Reset your password</h1><p class="mt-3 text-sm leading-6 text-slate-500">Enter the email address linked to your account and we’ll send you a secure reset link.</p></div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input id="email" class="form-input block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button class="w-full justify-center">
                {{ __('Email Password Reset Link') }}
            </x-primary-button>
        </div>
    </form>
    <p class="mt-8 text-center text-sm text-slate-500"><a href="{{ route('login') }}" class="font-semibold text-primary-700 hover:text-primary-800">Return to sign in</a></p>
</x-guest-layout>
