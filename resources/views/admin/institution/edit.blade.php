@extends('layouts.app')
@section('title', 'Institution settings · ' . institution_name())
@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <x-page-header eyebrow="Institution" title="Institution settings" subtitle="Your institution's identity, public website and parent-access policy. Every change is written to the audit log.">
        @if($institution->public_profile_enabled)<a href="{{ route('institutions.show', $institution->slug) }}" class="btn-secondary" target="_blank" rel="noopener"><x-icon name="external-link" class="h-4 w-4" /> View public website</a>@endif
    </x-page-header>

    <form method="POST" action="{{ route('universityadmin.institution.update') }}" class="space-y-5">
        @csrf @method('PUT')
        @if($errors->any())<div class="alert-danger" role="alert"><x-icon name="circle-alert" class="h-5 w-5 shrink-0" /><span>Nothing was saved. Check the highlighted fields.</span></div>@endif

        <fieldset class="fieldset">
            <legend class="fieldset-legend">Identity</legend>
            <div class="space-y-4">
                <div><label for="name" class="form-label">Name</label><input id="name" name="name" value="{{ old('name', $institution->name) }}" class="form-input" required maxlength="255">@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div class="field-grid">
                    <div><label for="type" class="form-label">Type of institution</label><select id="type" name="type" class="form-input">@foreach($types as $value => $label)<option value="{{ $value }}" @selected(old('type', $institution->type) === $value)>{{ $label }}</option>@endforeach</select><p class="form-help">Controls wording such as “Departments” or “Sections”.</p></div>
                    <div><label for="brand_color" class="form-label">Brand colour <span class="font-normal text-ink-muted">(optional)</span></label><div class="flex gap-2"><input id="brand_color" name="brand_color" value="{{ old('brand_color', $institution->brand_color) }}" class="form-input font-mono" pattern="#[0-9A-Fa-f]{6}" maxlength="7" placeholder="#2149D8">@if($institution->brand_color)<span class="h-10 w-10 shrink-0 rounded-md border border-line" style="background: {{ $institution->brand_color }}" aria-hidden="true"></span>@endif</div>@error('brand_color')<p class="form-error">{{ $message }}</p>@enderror<p class="form-help">A six-digit hex colour used on your public website.</p></div>
                </div>
                <div><label for="tagline" class="form-label">Tagline <span class="font-normal text-ink-muted">(optional)</span></label><input id="tagline" name="tagline" value="{{ old('tagline', $institution->tagline) }}" class="form-input" maxlength="160"></div>
                <div><label for="description" class="form-label">About the institution <span class="font-normal text-ink-muted">(optional)</span></label><textarea id="description" name="description" rows="4" class="form-input" maxlength="5000">{{ old('description', $institution->description) }}</textarea></div>
            </div>
        </fieldset>

        <fieldset class="fieldset">
            <legend class="fieldset-legend">Contact details</legend>
            <div class="space-y-4">
                <div><label for="address" class="form-label">Street address</label><input id="address" name="address" value="{{ old('address', $institution->address) }}" class="form-input" maxlength="255" autocomplete="street-address"></div>
                <div class="field-grid">
                    <div><label for="city" class="form-label">City or town</label><input id="city" name="city" value="{{ old('city', $institution->city) }}" class="form-input" maxlength="100"></div>
                    <div><label for="state" class="form-label">State</label><input id="state" name="state" value="{{ old('state', $institution->state) }}" class="form-input" maxlength="100"></div>
                    <div><label for="phone" class="form-label">Phone</label><input id="phone" type="tel" name="phone" value="{{ old('phone', $institution->phone) }}" class="form-input" maxlength="30"></div>
                    <div><label for="email" class="form-label">Public email</label><input id="email" type="email" name="email" value="{{ old('email', $institution->email) }}" class="form-input">@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
                </div>
                <div><label for="website" class="form-label">Website</label><input id="website" type="url" name="website" value="{{ old('website', $institution->website) }}" class="form-input" placeholder="https://">@error('website')<p class="form-error">{{ $message }}</p>@enderror</div>
            </div>
        </fieldset>

        <fieldset class="fieldset">
            <legend class="fieldset-legend">Parent access</legend>
            <div class="space-y-2" role="radiogroup">
                @foreach($policies as $value => $label)
                    <label class="flex cursor-pointer items-start gap-3 rounded-md border border-line p-3 text-sm text-ink-soft has-[:checked]:border-primary-400 has-[:checked]:bg-primary-50/50"><input type="radio" name="parent_access_policy" value="{{ $value }}" class="mt-0.5 h-4 w-4 border-line text-primary-600" @checked(old('parent_access_policy', $institution->parent_access_policy) === $value)> <span>{{ $label }}</span></label>
                @endforeach
            </div>
            <p class="form-help mt-3">Switching parent access off hides every student record from every parent at once. Approved links are kept and work again when you switch it back on.</p>
        </fieldset>

        <fieldset class="fieldset">
            <legend class="fieldset-legend">Public website</legend>
            <label class="flex items-start gap-3 text-sm text-ink-soft"><input type="checkbox" name="public_profile_enabled" value="1" class="form-check mt-0.5" @checked(old('public_profile_enabled', $institution->public_profile_enabled))> <span><strong class="text-ink">Publish a public website</strong> at <code class="break-all font-mono text-xs">{{ route('institutions.show', $institution->slug) }}</code> with your description, contact details, programmes, public events and an enquiry form. Student and staff records are never shown.</span></label>
        </fieldset>

        <p class="text-xs text-ink-muted">Currency ({{ strtoupper($institution->setting('currency') ?? 'NGN') }}) and timezone ({{ $institution->setting('timezone') ?: 'Africa/Lagos' }}) are set by the platform team.</p>

        <div class="sticky bottom-0 -mx-4 flex gap-2 border-t border-line bg-white/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-md sm:border"><button type="submit" class="btn-primary">Save settings</button><a href="{{ route('dashboard') }}" class="btn-ghost">Cancel</a></div>
    </form>
</div>
@endsection
