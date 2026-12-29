@extends('layouts.app')
@section('title', 'Alumni profile')
@php($breadcrumbs = ['Alumni profile' => null])
@section('content')
<x-page-header eyebrow="Alumni" title="Your alumni profile" subtitle="Stay connected with your institution. Nothing here is public unless you choose to be listed in the alumni directory." />
<form method="POST" action="{{ route('alumni.profile.update') }}" class="fieldset max-w-3xl space-y-4">
    @csrf @method('PUT')
    <div class="field-grid">
        <div><label class="form-label" for="gy">Graduation year</label><input id="gy" name="graduation_year" type="number" min="1950" max="{{ now()->year + 1 }}" class="form-input" value="{{ old('graduation_year', $profile->graduation_year) }}"></div>
        <div><label class="form-label" for="pn">Programme</label><input id="pn" name="programme_name" class="form-input" value="{{ old('programme_name', $profile->programme_name) }}"></div>
        <div><label class="form-label" for="cr">Current role</label><input id="cr" name="current_role" class="form-input" value="{{ old('current_role', $profile->current_role) }}"></div>
        <div><label class="form-label" for="org">Organisation</label><input id="org" name="organisation" class="form-input" value="{{ old('organisation', $profile->organisation) }}"></div>
        <div><label class="form-label" for="city">City</label><input id="city" name="city" class="form-input" value="{{ old('city', $profile->city) }}"></div>
    </div>
    <div><label class="form-label" for="bio">Short bio</label><textarea id="bio" name="bio" rows="4" maxlength="1000" class="form-input">{{ old('bio', $profile->bio) }}</textarea></div>
    <label class="flex items-start gap-3 rounded-md border border-line bg-paper p-4 text-sm"><input type="checkbox" name="directory_consent" value="1" class="form-check mt-0.5" @checked(old('directory_consent', $profile->directory_consent))>
        <span><span class="font-medium">List me in the public alumni directory</span><span class="block text-ink-muted">Shows your name, graduation year, programme, role, organisation, city and bio on your institution's public alumni page. Your email, phone, student number and results are never shown. You can withdraw at any time.</span></span></label>
    <div class="flex flex-wrap gap-3"><button class="btn-primary">Save profile</button></div>
</form>
@if($profile->exists)
<form method="POST" action="{{ route('alumni.profile.destroy') }}" class="mt-4" onsubmit="return confirm('Delete your alumni profile?')">@csrf @method('DELETE')<button class="btn-ghost text-danger-700">Delete alumni profile</button></form>
@endif
@endsection
