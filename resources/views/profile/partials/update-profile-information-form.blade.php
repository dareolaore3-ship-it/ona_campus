<div>
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">@csrf</form>
    <form method="post" action="{{ route('profile.update') }}" class="space-y-5">
        @csrf
        @method('patch')
        <div>
            <x-input-label for="name" :value="__('Full name')" />
            <x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" required autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>
        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="email" autocapitalize="none" spellcheck="false" />
            <x-input-error :messages="$errors->get('email')" />
            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <p class="form-help">This address isn't verified yet. <button form="send-verification" class="link text-xs">Send the verification email again</button></p>
                @if (session('status') === 'verification-link-sent')
                    <p class="form-help text-success-700" role="status">A new verification link has been sent.</p>
                @endif
            @endif
        </div>
        <div class="flex items-center gap-4">
            <button type="submit" class="btn-primary">Save profile</button>
            @if (session('status') === 'profile-updated')
                <p class="inline-flex items-center gap-1.5 text-sm text-success-700" role="status"><x-icon name="circle-check" class="h-4 w-4" /> Saved</p>
            @endif
        </div>
    </form>
</div>
