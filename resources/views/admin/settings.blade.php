@extends('layouts.app')
@section('title', 'Settings · ' . institution_name())
@section('content')
<div class="animate-fade-in max-w-2xl mx-auto">
    <div class="page-header"><h1 class="page-title">System Settings</h1><p class="page-subtitle">Configure global application settings</p></div>
    <div class="card p-6">
        <form method="POST" action="{{ route('superadmin.settings.update') }}" class="space-y-5">
            @csrf
            <div><label class="form-label">Application Name</label><input type="text" name="app_name" value="{{ $settings['app_name'] ?? 'Bamidele Olumilua University of Education, Science & Technology, Ikere-Ekiti' }}" class="form-input"></div>
            <div><label class="form-label">Support Email</label><input type="email" name="support_email" value="{{ $settings['support_email'] ?? '' }}" class="form-input"></div>
            <div class="flex items-center gap-3 pt-4 border-t border-secondary-100">
                <button type="submit" class="btn-primary">Save Settings</button>
            </div>
        </form>
    </div>
</div>
@endsection
