<form method="post" action="{{ route('password.update') }}" class="space-y-5">
    @csrf
    @method('put')
    <div>
        <x-input-label for="update_password_current_password" :value="__('Current password')" />
        <x-text-input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password" />
        <x-input-error :messages="$errors->updatePassword->get('current_password')" />
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="update_password_password" :value="__('New password')" />
            <x-text-input id="update_password_password" name="password" type="password" autocomplete="new-password" minlength="8" />
            <x-input-error :messages="$errors->updatePassword->get('password')" />
        </div>
        <div>
            <x-input-label for="update_password_password_confirmation" :value="__('Confirm new password')" />
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" />
        </div>
    </div>
    <div class="flex items-center gap-4">
        <button type="submit" class="btn-primary">Update password</button>
        @if (session('status') === 'password-updated')
            <p class="inline-flex items-center gap-1.5 text-sm text-success-700" role="status"><x-icon name="circle-check" class="h-4 w-4" /> Password updated</p>
        @endif
    </div>
</form>
