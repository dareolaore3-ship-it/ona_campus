@extends('layouts.app')
@section('title', 'Profile · ' . institution_name())
@section('content')
<div class="animate-fade-in max-w-2xl mx-auto">
    <div class="page-header"><h1 class="page-title">My Profile</h1><p class="page-subtitle">Manage your account settings</p></div>
    <div class="card p-6">
        <div class="flex items-center gap-4 mb-6 pb-6 border-b border-secondary-100">
            <img src="{{ auth()->user()->getAvatarUrl() }}" alt="" class="w-16 h-16 rounded-full object-cover">
            <div>
                <p class="text-lg font-semibold text-secondary-800">{{ auth()->user()->name }}</p>
                <p class="text-sm text-secondary-500">{{ auth()->user()->email }}</p>
                <p class="text-xs text-secondary-400 capitalize">{{ auth()->user()->role?->name }} &middot; Student ID: {{ $student->student_id }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('student.profile.update') }}" class="space-y-5">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div><label class="form-label">Name</label><input type="text" name="name" value="{{ auth()->user()->name }}" class="form-input" required></div>
                <div><label class="form-label">Phone</label><input type="tel" name="phone" value="{{ auth()->user()->phone }}" class="form-input"></div>
                <div><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" value="{{ auth()->user()->date_of_birth?->format('Y-m-d') }}" class="form-input"></div>
                <div><label class="form-label">Gender</label>
                    <select name="gender" class="form-input">
                        <option value="">Select</option>
                        <option value="male" {{ auth()->user()->gender == 'male' ? 'selected' : '' }}>Male</option>
                        <option value="female" {{ auth()->user()->gender == 'female' ? 'selected' : '' }}>Female</option>
                        <option value="other" {{ auth()->user()->gender == 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>
            </div>
            <div><label class="form-label">Address</label><textarea name="address" rows="2" class="form-input">{{ auth()->user()->address }}</textarea></div>
            <div class="flex items-center gap-3 pt-4 border-t border-secondary-100">
                <button type="submit" class="btn-primary">Update Profile</button>
            </div>
        </form>
        <div class="mt-8 pt-6 border-t border-secondary-100">
            <h3 class="font-semibold text-secondary-800 mb-4">Change Password</h3>
            <form method="POST" action="{{ route('student.password.change') }}" class="space-y-4">
                @csrf @method('PUT')
                <div><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-input" required></div>
                <div><label class="form-label">New Password</label><input type="password" name="password" class="form-input" required></div>
                <div><label class="form-label">Confirm Password</label><input type="password" name="password_confirmation" class="form-input" required></div>
                <button type="submit" class="btn-primary btn-sm">Change Password</button>
            </form>
        </div>
    </div>
</div>
<div class="mt-6">@include('profile.partials.privacy-data')</div>
@endsection
