<x-guest-layout>
    <x-auth-heading eyebrow="Sign in" title="Welcome back" lead="Sign in with your email or the account ID your institution gave you." />
    <x-auth-session-status class="mb-6" :status="session('status')" />
    <form method="POST" action="{{ route('login') }}" class="space-y-5" novalidate>
        @csrf
        <div>
            <x-input-label for="identifier" :value="__('Email or account ID')" />
            <x-text-input id="identifier" type="text" name="identifier" :value="old('identifier', old('email'))" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false" aria-describedby="identifier-help" />
            <p id="identifier-help" class="form-help">For example STU-2026-000001, a staff ID, or PAR-… for parents.</p>
            <x-input-error :messages="$errors->get('identifier')" />
        </div>
        <div x-data="{ visible: false }">
            <div class="flex items-center justify-between gap-3">
                <x-input-label for="password" :value="__('Password')" class="!mb-0" />
                @if(Route::has('password.request'))<a class="text-xs font-semibold text-primary-700 underline-offset-4 hover:underline" href="{{ route('password.request') }}">Forgot password?</a>@endif
            </div>
            <div class="relative mt-1.5">
                <x-text-input id="password" x-ref="password" class="pr-16" type="password" name="password" required autocomplete="current-password" />
                <button type="button" @click="visible = !visible; $refs.password.type = visible ? 'text' : 'password'" class="absolute inset-y-0 right-0 rounded-r-md px-3 text-xs font-semibold text-ink-muted hover:text-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500" :aria-pressed="visible.toString()" aria-controls="password"><span x-text="visible ? 'Hide' : 'Show'">Show</span><span class="sr-only"> password</span></button>
            </div>
            <x-input-error :messages="$errors->get('password')" />
        </div>
        <label for="remember" class="flex items-center gap-2.5 text-sm text-ink-soft"><input id="remember" type="checkbox" class="form-check" name="remember" @checked(old('remember'))> Keep me signed in on this device</label>
        <button class="btn-primary btn-lg w-full" type="submit">Sign in</button>
    </form>
    <div class="mt-8 border-t border-line pt-6 text-sm text-ink-muted">
        <p>Parent or community member? <a href="{{ route('register') }}" class="link">Create an account</a></p>
        <p class="mt-2">Students and staff get their accounts from their institution.</p>
    </div>
</x-guest-layout>
