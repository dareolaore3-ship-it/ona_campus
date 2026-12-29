@extends('layouts.app')
@section('title', 'My profile · ' . institution_name())
@php $user = auth()->user(); @endphp
@section('content')
<div class="space-y-8">
    <x-page-header eyebrow="Settings" title="My profile" subtitle="How your institution can reach you about your children." />

    <div class="max-w-4xl divide-y divide-line rounded-[var(--ona-radius)] border border-line bg-white">
        <section class="grid gap-6 p-5 sm:p-6 md:grid-cols-[14rem_1fr]" aria-labelledby="details-h">
            <div><h2 id="details-h" class="card-title">Contact details</h2><p class="mt-1 text-sm text-ink-muted">Shared only with staff at institutions where a student has approved your access.</p></div>
            <form method="POST" action="{{ route('parent.profile.update') }}" class="space-y-5">
                @csrf @method('PUT')
                <div class="grid gap-5 sm:grid-cols-2">
                    <div><x-input-label for="name" value="Full name" /><x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" required autocomplete="name" /><x-input-error :messages="$errors->get('name')" /></div>
                    <div><x-input-label for="phone" value="Phone" /><x-text-input id="phone" name="phone" type="tel" :value="old('phone', $user->phone)" autocomplete="tel" inputmode="tel" /><x-input-error :messages="$errors->get('phone')" /></div>
                    <div><x-input-label for="occupation" value="Occupation" /><x-text-input id="occupation" name="occupation" type="text" :value="old('occupation', $parent->occupation)" autocomplete="organization-title" /><x-input-error :messages="$errors->get('occupation')" /></div>
                    <div><x-input-label for="emergency_contact" value="Emergency contact number" /><x-text-input id="emergency_contact" name="emergency_contact" type="tel" :value="old('emergency_contact', $parent->emergency_contact)" inputmode="tel" /><x-input-error :messages="$errors->get('emergency_contact')" /></div>
                </div>
                <div><x-input-label for="address" value="Address" /><textarea id="address" name="address" rows="2" class="form-input" autocomplete="street-address">{{ old('address', $user->address) }}</textarea><x-input-error :messages="$errors->get('address')" /></div>
                <button type="submit" class="btn-primary">Save details</button>
            </form>
        </section>
        <section class="grid gap-6 p-5 sm:p-6 md:grid-cols-[14rem_1fr]" aria-labelledby="account-h">
            <div><h2 id="account-h" class="card-title">Sign-in &amp; notifications</h2></div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('profile.edit') }}" class="btn-secondary"><x-icon name="key-round" class="h-4 w-4" /> Email, password &amp; account</a>
                <a href="{{ route('notifications.preferences') }}" class="btn-secondary"><x-icon name="bell" class="h-4 w-4" /> Notification preferences</a>
            </div>
        </section>
        @include('profile.partials.privacy-data')
    </div>
</div>
@endsection
