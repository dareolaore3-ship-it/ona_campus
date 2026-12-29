@extends('layouts.app')
@section('title', 'Departments · ' . institution_name())
@section('content')
<x-page-header eyebrow="Academic structure" title="Departments" :subtitle="$departments->total() . ' ' . \Illuminate\Support\Str::plural('department', $departments->total()) . '. Faculties and programmes are managed under Structure.'">
    <a href="{{ route('universityadmin.academics') }}" class="btn-secondary"><x-icon name="layers" class="h-4 w-4" /> Faculties & programmes</a>
    <a href="#new-department" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New department</a>
</x-page-header>

@if($departments->isEmpty())
    <x-empty title="No departments yet" icon="building-2">Create the first department below. Courses, lecturers and students are then attached to it.</x-empty>
@else
    <div class="table-wrap">
        <table class="data-table">
            <caption class="sr-only">Departments</caption>
            <thead><tr><th scope="col">Department</th><th scope="col">Code</th><th scope="col">Head</th><th scope="col" class="num">Students</th><th scope="col" class="num">Lecturers</th><th scope="col" class="num">Courses</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @foreach($departments as $dept)
                    <tr>
                        <td><span class="font-medium text-ink">{{ $dept->name }}</span>@if($dept->description)<span class="block max-w-md truncate text-xs text-ink-muted">{{ $dept->description }}</span>@endif</td>
                        <td class="whitespace-nowrap font-mono text-xs">{{ $dept->code ?? '—' }}</td>
                        <td>{{ $dept->head_name ?: '—' }}</td>
                        <td class="num">{{ $dept->students_count }}</td>
                        <td class="num">{{ $dept->lecturers_count }}</td>
                        <td class="num">{{ $dept->courses_count }}</td>
                        <td><x-status-badge :status="$dept->is_active ? 'active' : 'closed'" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $departments->links() }}</div>
@endif

<section id="new-department" class="fieldset mt-8 max-w-3xl" aria-labelledby="nd-h">
    <h2 id="nd-h" class="fieldset-legend">New department</h2>
    <form method="POST" action="{{ route('universityadmin.departments.store') }}" class="field-grid">
        @csrf
        <div><label class="form-label" for="d-name">Name</label><input id="d-name" name="name" value="{{ old('name') }}" class="form-input" required maxlength="255">@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
        <div><label class="form-label" for="d-code">Code</label><input id="d-code" name="code" value="{{ old('code') }}" class="form-input" required maxlength="50" placeholder="e.g. CSC">@error('code')<p class="form-error">{{ $message }}</p>@enderror</div>
        <div><label class="form-label" for="d-head">Head of department (optional)</label><input id="d-head" name="head_name" value="{{ old('head_name') }}" class="form-input" maxlength="255"></div>
        <div class="sm:col-span-2"><label class="form-label" for="d-desc">Description (optional, shown on the public website)</label><textarea id="d-desc" name="description" rows="3" class="form-input">{{ old('description') }}</textarea></div>
        <div class="sm:col-span-2"><button type="submit" class="btn-primary">Create department</button></div>
    </form>
</section>
@endsection
