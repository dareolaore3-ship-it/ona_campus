<x-guest-layout>
    <x-auth-heading eyebrow="Secure area" title="Confirm your password" lead="You're about to change something sensitive. Enter your password to continue." />
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf
        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" type="password" name="password" required autofocus autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>
        <button type="submit" class="btn-primary btn-lg w-full">Confirm and continue</button>
    </form>
</x-guest-layout>
