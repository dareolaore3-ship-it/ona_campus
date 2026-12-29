@extends('layouts.app')
@section('title', 'Account settings · ' . institution_name())
@php $user = auth()->user(); @endphp
@section('content')
<div class="space-y-8">
    <x-page-header eyebrow="Settings" title="Account" subtitle="Your sign-in details, password, notifications and personal data." />

    <div class="max-w-4xl divide-y divide-line rounded-[var(--ona-radius)] border border-line bg-white">
        <section class="grid gap-6 p-5 sm:p-6 md:grid-cols-[14rem_1fr]" aria-labelledby="profile-h">
            <div><h2 id="profile-h" class="card-title">Profile</h2><p class="mt-1 text-sm text-ink-muted">The name and email people at your institution see.</p></div>
            @include('profile.partials.update-profile-information-form')
        </section>
        <section class="grid gap-6 p-5 sm:p-6 md:grid-cols-[14rem_1fr]" aria-labelledby="password-h">
            <div><h2 id="password-h" class="card-title">Password</h2><p class="mt-1 text-sm text-ink-muted">Use at least 8 characters. You stay signed in on this device after changing it.</p></div>
            @include('profile.partials.update-password-form')
        </section>
        <section class="grid gap-6 p-5 sm:p-6 md:grid-cols-[14rem_1fr]" aria-labelledby="notify-h">
            <div><h2 id="notify-h" class="card-title">Notifications</h2><p class="mt-1 text-sm text-ink-muted">Choose which updates reach you by email.</p></div>
            <div><a href="{{ route('notifications.preferences') }}" class="btn-secondary"><x-icon name="bell" class="h-4 w-4" /> Notification preferences</a></div>
        </section>
        @include('profile.partials.privacy-data')
        <section class="grid gap-6 p-5 sm:p-6 md:grid-cols-[14rem_1fr]" aria-labelledby="close-h">
            <div><h2 id="close-h" class="card-title">Close account</h2><p class="mt-1 text-sm text-ink-muted">Permanently remove your sign-in.</p></div>
            @if($user->hasAnyRole([\App\Models\Role::PARENT, \App\Models\Role::COMMUNITY_USER]))
                @include('profile.partials.delete-user-form')
            @else
                <div><p class="text-sm leading-6 text-ink-soft">Your account holds institutional records, so only your institution's administrator can close it.</p>@error('password', 'userDeletion')<p class="form-error" role="alert">{{ $message }}</p>@enderror</div>
            @endif
        </section>
    </div>
</div>
@endsection
