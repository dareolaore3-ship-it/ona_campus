<x-guest-layout>
    <div class="mb-8"><p class="text-xs font-bold uppercase tracking-[.2em] text-primary-700">Secure area</p><h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-slate-900">Confirm your password</h1><p class="mt-3 text-sm leading-6 text-slate-500">
        {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
    </p></div>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="form-input block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex justify-end mt-4">
            <x-primary-button class="w-full justify-center">
                {{ __('Confirm') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
