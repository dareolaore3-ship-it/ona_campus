@extends('layouts.app')

@section('title', 'Create University · ' . institution_name())

@section('content')
<div class="animate-fade-in max-w-2xl mx-auto">
    <div class="page-header">
        <h1 class="page-title">Create University</h1>
        <p class="page-subtitle">Add a new university to the system</p>
    </div>
    <div class="card p-6">
        <form method="POST" action="{{ route('superadmin.universities.store') }}" class="space-y-5">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div><label class="form-label">Name</label><input type="text" name="name" class="form-input" required></div>
                <div><label class="form-label">Code</label><input type="text" name="code" class="form-input" required></div>
                <div><label class="form-label">Email</label><input type="email" name="email" class="form-input"></div>
                <div><label class="form-label">Phone</label><input type="text" name="phone" class="form-input"></div>
                <div><label class="form-label">Website</label><input type="url" name="website" class="form-input"></div>
                <div><label class="form-label">City</label><input type="text" name="city" class="form-input"></div>
                <div><label class="form-label">State</label><input type="text" name="state" class="form-input"></div>
                <div><label class="form-label">Country</label><input type="text" name="country" class="form-input"></div>
                <div><label class="form-label">Status</label>
                    <select name="status" class="form-input">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
                <div><label class="form-label">Admin</label>
                    <select name="admin_id" class="form-input">
                        <option value="">Select Admin</option>
                        @foreach($admins as $admin)
                            <option value="{{ $admin->id }}">{{ $admin->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div><label class="form-label">Address</label><textarea name="address" rows="2" class="form-input"></textarea></div>
            <div><label class="form-label">Description</label><textarea name="description" rows="3" class="form-input"></textarea></div>
            <div class="flex items-center gap-3 pt-4 border-t border-secondary-100">
                <button type="submit" class="btn-primary">Create University</button>
                <a href="{{ route('superadmin.universities') }}" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
