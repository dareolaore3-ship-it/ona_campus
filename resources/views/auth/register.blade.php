<x-guest-layout>
    <div class="mb-8"><p class="text-xs font-bold uppercase tracking-[.2em] text-primary-700">{{ brand_name() }}</p><h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-slate-900">Create your account</h1><p class="mt-3 text-sm leading-6 text-slate-500">Join your institution's community and access the services available to you.</p><p class="mt-4 rounded-xl border border-primary-100 bg-primary-50 p-4 text-sm leading-6 text-primary-800">Students and staff accounts are created by the university. If you are a student or staff member, use the official account provided by your institution.</p></div>
    <form method="POST" action="{{ route('register') }}" class="space-y-4" x-data="{ role: @js(old('role', '')) }">@csrf
        <div>
            <x-input-label for="role" :value="__('What type of account are you creating?')" />
            <select id="role" name="role" class="form-input mt-1 block w-full" required x-model="role">
                <option value="">Select account type</option>
                <option value="parent" @selected(old('role') === 'parent')>Parent</option>
                <option value="community-user" @selected(old('role') === 'community-user')>Community Member</option>
            </select>
            <x-input-error :messages="$errors->get('role')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="university_id" :value="__('Institution')" />
            <select id="university_id" name="university_id" class="form-input mt-1 block w-full" x-bind:required="role === 'parent'">
                <option value="">{{ $universities->isEmpty() ? 'No institutions are open for registration yet' : 'Select your child’s institution' }}</option>
                @foreach($universities as $institution)
                    <option value="{{ $institution->id }}" @selected((string) old('university_id') === (string) $institution->id)>{{ $institution->name }}</option>
                @endforeach
            </select>
            <p class="form-help" x-show="role === 'parent'">Required for parents. Your child must approve your request before you can see any of their records.</p>
            <p class="form-help" x-show="role !== 'parent'">Optional for community members.</p>
            <x-input-error :messages="$errors->get('university_id')" class="mt-2" />
        </div>
        <div><x-input-label for="name" :value="__('Full name')" /><x-text-input id="name" class="form-input mt-1 block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" /><x-input-error :messages="$errors->get('name')" class="mt-2" /></div>
        <div><x-input-label for="email" :value="__('Email address')" /><x-text-input id="email" class="form-input mt-1 block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" /><x-input-error :messages="$errors->get('email')" class="mt-2" /></div>
        <div><x-input-label for="password" :value="__('Password')" /><x-text-input id="password" class="form-input mt-1 block w-full" type="password" name="password" required autocomplete="new-password" /><p class="mt-1 text-xs text-slate-400">Use at least 8 characters with a mix of letters and numbers.</p><x-input-error :messages="$errors->get('password')" class="mt-2" /></div>
        <div><x-input-label for="password_confirmation" :value="__('Confirm password')" /><x-text-input id="password_confirmation" class="form-input mt-1 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" /></div>
        <div class="flex items-start gap-3 rounded-lg border border-border bg-surface-muted p-3">
            <input id="privacy_consent" name="privacy_consent" type="checkbox" value="1" class="mt-1 rounded border-border text-primary-700 focus:ring-primary-500" required @checked(old('privacy_consent'))>
            <label for="privacy_consent" class="text-sm leading-6 text-text-secondary">I have read the <a href="{{ route('privacy') }}" class="font-semibold text-primary-700 underline" target="_blank" rel="noopener">privacy notice</a> and agree to my information being processed to provide this account.</label>
        </div>
        <x-input-error :messages="$errors->get('privacy_consent')" class="mt-2" />
        <button class="btn-primary w-full" type="submit">Create account</button>
    </form>
    <p class="mt-8 text-center text-sm text-slate-500">Already registered? <a href="{{ route('login') }}" class="font-semibold text-primary-700 hover:text-primary-800">Sign in</a></p>
</x-guest-layout>
