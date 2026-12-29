@extends('layouts.app')
@section('title', 'Institution settings · ' . institution_name())
@section('content')
<div class="page-header"><div><h1 class="page-title">Institution settings</h1><p class="page-subtitle">Your institution's identity, public page and parent-access policy. Changes are recorded in the audit log.</p></div>
@if($institution->public_profile_enabled)<a href="{{ route('institutions.show', $institution->slug) }}" class="btn-secondary btn-sm" target="_blank" rel="noopener">View public page</a>@endif</div>

<form method="POST" action="{{ route('universityadmin.institution.update') }}" class="space-y-6">
    @csrf @method('PUT')
    <section class="card grid gap-4 p-6 md:grid-cols-2" aria-labelledby="identity-heading">
        <h2 id="identity-heading" class="text-base font-bold md:col-span-2">Identity</h2>
        <div class="md:col-span-2"><label for="name" class="form-label">Name</label><input id="name" name="name" value="{{ old('name', $institution->name) }}" class="form-input w-full" required maxlength="255">@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
        <div><label for="type" class="form-label">Type of institution</label><select id="type" name="type" class="form-input w-full">@foreach($types as $value => $label)<option value="{{ $value }}" @selected(old('type', $institution->type) === $value)>{{ $label }}</option>@endforeach</select><p class="form-help">Controls wording such as “Departments” or “Sections” on your public page.</p></div>
        <div><label for="brand_color" class="form-label">Brand colour <span class="font-normal text-secondary-400">(optional, e.g. #2149D8)</span></label><input id="brand_color" name="brand_color" value="{{ old('brand_color', $institution->brand_color) }}" class="form-input w-full" pattern="#[0-9A-Fa-f]{6}" maxlength="7">@error('brand_color')<p class="form-error">{{ $message }}</p>@enderror</div>
        <div class="md:col-span-2"><label for="tagline" class="form-label">Tagline <span class="font-normal text-secondary-400">(optional)</span></label><input id="tagline" name="tagline" value="{{ old('tagline', $institution->tagline) }}" class="form-input w-full" maxlength="160"></div>
        <div class="md:col-span-2"><label for="description" class="form-label">About the institution <span class="font-normal text-secondary-400">(optional)</span></label><textarea id="description" name="description" rows="4" class="form-input w-full" maxlength="5000">{{ old('description', $institution->description) }}</textarea></div>
    </section>

    <section class="card grid gap-4 p-6 md:grid-cols-2" aria-labelledby="contact-heading">
        <h2 id="contact-heading" class="text-base font-bold md:col-span-2">Contact details</h2>
        <div class="md:col-span-2"><label for="address" class="form-label">Address</label><input id="address" name="address" value="{{ old('address', $institution->address) }}" class="form-input w-full" maxlength="255"></div>
        <div><label for="city" class="form-label">City / town</label><input id="city" name="city" value="{{ old('city', $institution->city) }}" class="form-input w-full" maxlength="100"></div>
        <div><label for="state" class="form-label">State</label><input id="state" name="state" value="{{ old('state', $institution->state) }}" class="form-input w-full" maxlength="100"></div>
        <div><label for="phone" class="form-label">Phone</label><input id="phone" name="phone" value="{{ old('phone', $institution->phone) }}" class="form-input w-full" maxlength="30"></div>
        <div><label for="email" class="form-label">Public email</label><input id="email" type="email" name="email" value="{{ old('email', $institution->email) }}" class="form-input w-full">@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
        <div class="md:col-span-2"><label for="website" class="form-label">Website</label><input id="website" type="url" name="website" value="{{ old('website', $institution->website) }}" class="form-input w-full" placeholder="https://">@error('website')<p class="form-error">{{ $message }}</p>@enderror</div>
    </section>

    <section class="card space-y-4 p-6" aria-labelledby="privacy-heading">
        <h2 id="privacy-heading" class="text-base font-bold">Parent access and public page</h2>
        <fieldset>
            <legend class="form-label">Parent access policy</legend>
            <div class="mt-2 space-y-2">
                @foreach($policies as $value => $label)
                    <label class="flex items-start gap-3 rounded-lg border border-border p-3 text-sm"><input type="radio" name="parent_access_policy" value="{{ $value }}" class="mt-1 text-primary-700" @checked(old('parent_access_policy', $institution->parent_access_policy) === $value)> <span>{{ $label }}</span></label>
                @endforeach
            </div>
            <p class="form-help">Switching parent access off hides all student records from every parent at once; approved links are kept and work again if you switch it back on.</p>
        </fieldset>
        <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="public_profile_enabled" value="1" class="mt-1 rounded border-border text-primary-700" @checked(old('public_profile_enabled', $institution->public_profile_enabled))> <span><strong>Publish a public page</strong> at <code class="text-xs">{{ route('institutions.show', $institution->slug) }}</code> with your name, description, contact details, departments, public events and an enquiry form. No people or academic records are ever shown.</span></label>
    </section>

    <button type="submit" class="btn-primary">Save settings</button>
</form>
@endsection
