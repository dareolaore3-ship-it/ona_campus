@extends('layouts.app')
@section('title', 'Profile · ' . institution_name())
@section('content')
<div class="animate-fade-in max-w-2xl mx-auto">
    <div class="page-header"><h1 class="page-title">My Profile</h1><p class="page-subtitle">Manage your account</p></div>
    <div class="card p-6">
        <form method="POST" action="{{ route('parent.profile.update') }}" class="space-y-5">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div><label class="form-label">Name</label><input type="text" name="name" value="{{ auth()->user()->name }}" class="form-input" required></div>
                <div><label class="form-label">Phone</label><input type="tel" name="phone" value="{{ auth()->user()->phone }}" class="form-input"></div>
                <div><label class="form-label">Occupation</label><input type="text" name="occupation" value="{{ $parent->occupation }}" class="form-input"></div>
                <div><label class="form-label">Emergency Contact</label><input type="tel" name="emergency_contact" value="{{ $parent->emergency_contact }}" class="form-input"></div>
            </div>
            <div><label class="form-label">Address</label><textarea name="address" rows="2" class="form-input">{{ auth()->user()->address }}</textarea></div>
            <button type="submit" class="btn-primary">Update Profile</button>
        </form>
    </div>
</div>
<div class="mt-6">@include('profile.partials.privacy-data')</div>
@endsection
