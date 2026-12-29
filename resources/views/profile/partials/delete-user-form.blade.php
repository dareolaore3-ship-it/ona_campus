<div x-data="{ confirming: {{ $errors->userDeletion->isNotEmpty() ? 'true' : 'false' }} }">
    <p class="text-sm leading-6 text-ink-soft">Deleting your account removes your sign-in and personal details permanently. Download your data first if you want a copy.</p>
    <button type="button" class="btn-secondary mt-4 !text-danger-700" x-show="!confirming" @click="confirming = true; $nextTick(() => $refs.deletePassword.focus())" aria-controls="delete-account-form">Delete my account…</button>
    <form id="delete-account-form" method="post" action="{{ route('profile.destroy') }}" class="mt-4 space-y-4 rounded-md border border-danger-100 bg-danger-50/50 p-4" x-show="confirming" x-cloak>
        @csrf
        @method('delete')
        <p class="text-sm font-semibold text-danger-700">This can't be undone. Enter your password to confirm.</p>
        <div>
            <x-input-label for="delete_password" :value="__('Password')" />
            <x-text-input id="delete_password" name="password" type="password" autocomplete="current-password" x-ref="deletePassword" />
            <x-input-error :messages="$errors->userDeletion->get('password')" />
        </div>
        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn-danger">Delete account permanently</button>
            <button type="button" class="btn-ghost" @click="confirming = false">Cancel</button>
        </div>
    </form>
</div>
