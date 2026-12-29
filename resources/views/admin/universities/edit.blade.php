@extends('layouts.app')

@section('title', 'Edit University · ' . institution_name())

@section('content')
<div class="animate-fade-in max-w-2xl mx-auto">
    <div class="page-header">
        <h1 class="page-title">Edit University</h1>
        <p class="page-subtitle">{{ $university->name }}</p>
    </div>
    <div class="card p-6">
        <form method="POST" action="{{ route('superadmin.universities.update', $university) }}" class="space-y-5">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div><label class="form-label">Name</label><input type="text" name="name" value="{{ old('name', $university->name) }}" class="form-input" required></div>
                <div><label class="form-label">Code</label><input type="text" name="code" value="{{ old('code', $university->code) }}" class="form-input" required></div>
                <div><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email', $university->email) }}" class="form-input"></div>
                <div><label class="form-label">Phone</label><input type="text" name="phone" value="{{ old('phone', $university->phone) }}" class="form-input"></div>
                <div><label class="form-label">Website</label><input type="url" name="website" value="{{ old('website', $university->website) }}" class="form-input"></div>
                <div><label class="form-label">City</label><input type="text" name="city" value="{{ old('city', $university->city) }}" class="form-input"></div>
                <div><label class="form-label">State</label><input type="text" name="state" value="{{ old('state', $university->state) }}" class="form-input"></div>
                <div><label class="form-label">Country</label><input type="text" name="country" value="{{ old('country', $university->country) }}" class="form-input"></div>
                <div><label class="form-label">Status</label>
                    <select name="status" class="form-input">
                        <option value="active" {{ $university->status == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ $university->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="suspended" {{ $university->status == 'suspended' ? 'selected' : '' }}>Suspended</option>
                    </select>
                </div>
                <div><label class="form-label">Admin</label>
                    <select name="admin_id" class="form-input">
                        <option value="">Select Admin</option>
                        @foreach($admins as $admin)
                            <option value="{{ $admin->id }}" {{ $university->admin_id == $admin->id ? 'selected' : '' }}>{{ $admin->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div><label class="form-label">Address</label><textarea name="address" rows="2" class="form-input">{{ old('address', $university->address) }}</textarea></div>
            <div><label class="form-label">Description</label><textarea name="description" rows="3" class="form-input">{{ old('description', $university->description) }}</textarea></div>
            <div class="flex items-center gap-3 pt-4 border-t border-secondary-100">
                <button type="submit" class="btn-primary">Update University</button>
                <a href="{{ route('superadmin.universities') }}" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
