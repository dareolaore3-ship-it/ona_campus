<x-guest-layout>
    <x-auth-heading eyebrow="Create an account" title="Join as a parent or community member" lead="Students and staff don't register here: your institution creates your account and sends you a link to set your password." />
    <form method="POST" action="{{ route('register') }}" class="space-y-5" x-data="{ role: @js(old('role', '')) }">
        @csrf
        <fieldset>
            <legend class="form-label">I am registering as</legend>
            <div class="grid grid-cols-2 gap-3">
                @foreach(['parent' => ['Parent or guardian', 'heart-handshake'], 'community-user' => ['Community member', 'users']] as $value => [$label, $icon])
                    <label class="flex cursor-pointer items-center gap-2.5 rounded-md border border-line bg-white px-3 py-3 text-sm font-medium text-ink transition-colors has-[:checked]:border-primary-600 has-[:checked]:bg-primary-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary-500">
                        <input type="radio" name="role" value="{{ $value }}" class="sr-only" x-model="role" required @checked(old('role') === $value)>
                        <x-icon :name="$icon" class="h-4 w-4 shrink-0 text-primary-700" /> {{ $label }}
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('role')" />
        </fieldset>
        <div>
            <x-input-label for="university_id"><span x-text="role === 'parent' ? 'Your child\'s institution' : 'Institution (optional)'">Institution</span></x-input-label>
            <select id="university_id" name="university_id" class="form-input" x-bind:required="role === 'parent'" aria-describedby="university-help">
                <option value="">{{ $universities->isEmpty() ? 'No institutions are open for registration yet' : 'Select an institution' }}</option>
                @foreach($universities as $institution)
                    <option value="{{ $institution->id }}" @selected((string) old('university_id') === (string) $institution->id)>{{ $institution->name }}</option>
                @endforeach
            </select>
            <p id="university-help" class="form-help" x-show="role === 'parent'">Your child approves your request before you can see any of their records.</p>
            <x-input-error :messages="$errors->get('university_id')" />
        </div>
        <div><x-input-label for="name" :value="__('Full name')" /><x-text-input id="name" type="text" name="name" :value="old('name')" required autocomplete="name" /><x-input-error :messages="$errors->get('name')" /></div>
        <div><x-input-label for="email" :value="__('Email address')" /><x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="email" autocapitalize="none" spellcheck="false" /><x-input-error :messages="$errors->get('email')" /></div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div><x-input-label for="password" :value="__('Password')" /><x-text-input id="password" type="password" name="password" required autocomplete="new-password" minlength="8" aria-describedby="password-help" /><x-input-error :messages="$errors->get('password')" /></div>
            <div><x-input-label for="password_confirmation" :value="__('Confirm password')" /><x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" /></div>
        </div>
        <p id="password-help" class="form-help !-mt-2">At least 8 characters.</p>
        <div class="flex items-start gap-3 rounded-md border border-line bg-white p-3">
            <input id="privacy_consent" name="privacy_consent" type="checkbox" value="1" class="form-check mt-1" required @checked(old('privacy_consent'))>
            <label for="privacy_consent" class="text-sm leading-6 text-ink-soft">I have read the <a href="{{ route('privacy') }}" class="link" target="_blank" rel="noopener">privacy notice<span class="sr-only"> (opens in a new tab)</span></a> and agree to my information being processed to provide this account.</label>
        </div>
        <x-input-error :messages="$errors->get('privacy_consent')" />
        <button class="btn-primary btn-lg w-full" type="submit">Create account</button>
    </form>
    <p class="mt-8 border-t border-line pt-6 text-sm text-ink-muted">Already have an account? <a href="{{ route('login') }}" class="link">Sign in</a></p>
</x-guest-layout>
