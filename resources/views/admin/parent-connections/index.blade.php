@extends('layouts.app')

@section('title', 'Parent Connections · ' . institution_name())

@section('content')
<div class="animate-fade-in">
    <div class="page-header">
        <h1 class="page-title">Parent–Student Connections</h1>
        <p class="page-subtitle">Manually approve a connection between existing accounts in your university.</p>
    </div>

    @if(session('success')) <div class="mb-6 rounded-lg bg-success-50 p-4 text-sm text-success-700">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="mb-6 rounded-lg bg-danger-50 p-4 text-sm text-danger-700">{{ $errors->first() }}</div> @endif

    <div class="card mb-6 p-5 text-sm text-secondary-600">
        This administrative connection is immediately approved. The parent will have access to information permitted by the existing parent dashboard.
    </div>

    <form method="GET" class="card mb-6 grid grid-cols-1 gap-4 p-6 md:grid-cols-2">
        <div><label class="form-label" for="parent_search">Search parents</label><input id="parent_search" name="parent_search" value="{{ $parentSearch }}" class="form-input w-full" placeholder="Name, email, or parent ID"></div>
        <div><label class="form-label" for="student_search">Search students</label><input id="student_search" name="student_search" value="{{ $studentSearch }}" class="form-input w-full" placeholder="Name, email, or student ID"></div>
        <div class="md:col-span-2"><button class="btn-secondary" type="submit">Search</button></div>
    </form>

    <form method="POST" action="{{ route('universityadmin.parent-connections.store') }}" class="card p-6" onsubmit="return confirm('Are you sure you want to connect this parent to this student? Once connected, the parent will have access to the student information permitted by the existing parent dashboard.');">
        @csrf
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div><label class="form-label" for="parent_id">Parent</label><select id="parent_id" name="parent_id" class="form-input w-full" required><option value="">Select a parent</option>@foreach($parents as $parent)<option value="{{ $parent->id }}" @selected(old('parent_id') == $parent->id)>{{ $parent->user->name }} — {{ $parent->user->email }}{{ $parent->parent_id ? ' — '.$parent->parent_id : '' }}</option>@endforeach</select></div>
            <div><label class="form-label" for="student_id">Student</label><select id="student_id" name="student_id" class="form-input w-full" required><option value="">Select a student</option>@foreach($students as $student)<option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->user->name }} — {{ $student->student_id }}{{ $student->department ? ' — '.$student->department->name : '' }}</option>@endforeach</select></div>
        </div>
        <button class="btn-primary mt-6" type="submit">Connect Parent &amp; Student</button>
    </form>
</div>
@endsection
