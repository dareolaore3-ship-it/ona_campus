@extends('layouts.app')
@section('title', 'Platform settings · ' . brand_name())
@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <x-page-header eyebrow="Platform" title="Platform settings" subtitle="Applies to every institution. Each institution manages its own name, currency and policies from its institution settings." />
    <form method="POST" action="{{ route('superadmin.settings.update') }}" class="fieldset space-y-5">
        @csrf
        <div><label class="form-label" for="app_name">Product name</label><input id="app_name" type="text" name="app_name" value="{{ old('app_name', $settings['app_name'] ?? brand_name()) }}" class="form-input" maxlength="120">@error('app_name')<p class="form-error">{{ $message }}</p>@enderror<p class="form-help">Shown in page titles and emails when no institution applies.</p></div>
        <div><label class="form-label" for="support_email">Support email</label><input id="support_email" type="email" name="support_email" value="{{ old('support_email', $settings['support_email'] ?? '') }}" class="form-input" placeholder="support@example.com">@error('support_email')<p class="form-error">{{ $message }}</p>@enderror<p class="form-help">Where institution administrators can reach the platform team.</p></div>
        <div class="border-t border-line pt-5"><button type="submit" class="btn-primary">Save settings</button></div>
    </form>
</div>
@endsection
