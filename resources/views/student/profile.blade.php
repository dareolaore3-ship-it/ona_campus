@extends('layouts.app')
@section('title', 'My profile · ' . institution_name())
@php $user = auth()->user(); @endphp
@section('content')
<div class="space-y-8">
    <x-page-header eyebrow="Settings" title="My profile" :subtitle="$student->student_id . ' · ' . ($student->programme?->name ?? $student->department?->name ?? 'Department not assigned') . ' · Level ' . $student->year" />

    <div class="max-w-4xl divide-y divide-line rounded-[var(--ona-radius)] border border-line bg-white">
        <section class="grid gap-6 p-5 sm:p-6 md:grid-cols-[14rem_1fr]" aria-labelledby="details-h">
            <div><h2 id="details-h" class="card-title">Personal details</h2><p class="mt-1 text-sm text-ink-muted">Your student number, programme and level are kept by the registry. Ask them to correct those.</p></div>
            <form method="POST" action="{{ route('student.profile.update') }}" class="space-y-5">
                @csrf @method('PUT')
                <div class="grid gap-5 sm:grid-cols-2">
                    <div><x-input-label for="name" value="Full name" /><x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" required autocomplete="name" /><x-input-error :messages="$errors->get('name')" /></div>
                    <div><x-input-label for="phone" value="Phone" /><x-text-input id="phone" name="phone" type="tel" :value="old('phone', $user->phone)" autocomplete="tel" inputmode="tel" /><x-input-error :messages="$errors->get('phone')" /></div>
                    <div><x-input-label for="date_of_birth" value="Date of birth" /><x-text-input id="date_of_birth" name="date_of_birth" type="date" :value="old('date_of_birth', $user->date_of_birth?->format('Y-m-d'))" autocomplete="bday" /><x-input-error :messages="$errors->get('date_of_birth')" /></div>
                    <div><x-input-label for="gender" value="Gender" />
                        <select id="gender" name="gender" class="form-input">
                            <option value="">Prefer not to say</option>
                            @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $label)<option value="{{ $value }}" @selected(old('gender', $user->gender) === $value)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div><x-input-label for="address" value="Address" /><textarea id="address" name="address" rows="2" class="form-input" autocomplete="street-address">{{ old('address', $user->address) }}</textarea><x-input-error :messages="$errors->get('address')" /></div>
                <button type="submit" class="btn-primary">Save details</button>
            </form>
        </section>
        <section class="grid gap-6 p-5 sm:p-6 md:grid-cols-[14rem_1fr]" aria-labelledby="password-h">
            <div><h2 id="password-h" class="card-title">Password</h2><p class="mt-1 text-sm text-ink-muted">At least 8 characters.</p></div>
            <form method="POST" action="{{ route('student.password.change') }}" class="space-y-5">
                @csrf @method('PUT')
                <div><x-input-label for="current_password" value="Current password" /><x-text-input id="current_password" name="current_password" type="password" required autocomplete="current-password" /><x-input-error :messages="$errors->get('current_password')" /></div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div><x-input-label for="password" value="New password" /><x-text-input id="password" name="password" type="password" required autocomplete="new-password" minlength="8" /><x-input-error :messages="$errors->get('password')" /></div>
                    <div><x-input-label for="password_confirmation" value="Confirm new password" /><x-text-input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" /></div>
                </div>
                <button type="submit" class="btn-primary">Update password</button>
            </form>
        </section>
        <section class="grid gap-6 p-5 sm:p-6 md:grid-cols-[14rem_1fr]" aria-labelledby="more-h">
            <div><h2 id="more-h" class="card-title">Privacy &amp; notifications</h2></div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('student.parent-requests') }}" class="btn-secondary"><x-icon name="heart-handshake" class="h-4 w-4" /> Parent access</a>
                <a href="{{ route('notifications.preferences') }}" class="btn-secondary"><x-icon name="bell" class="h-4 w-4" /> Notification preferences</a>
            </div>
        </section>
        @include('profile.partials.privacy-data')
    </div>
</div>
@endsection
