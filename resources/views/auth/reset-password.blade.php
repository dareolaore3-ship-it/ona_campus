<x-guest-layout>
    <div class="mb-8"><p class="text-xs font-bold uppercase tracking-[.2em] text-primary-700">Account recovery</p><h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-slate-900">Choose a new password</h1><p class="mt-3 text-sm leading-6 text-slate-500">Create a new secure password for your {{ brand_name() }} account.</p></div>
    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input id="email" class="form-input block mt-1 w-full" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                                type="password"
                                name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button class="w-full justify-center">
                {{ __('Reset Password') }}
            </x-primary-button>
        </div>
    </form>
    <p class="mt-8 text-center text-sm text-slate-500"><a href="{{ route('login') }}" class="font-semibold text-primary-700 hover:text-primary-800">Return to sign in</a></p>
</x-guest-layout>
