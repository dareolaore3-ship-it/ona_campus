@extends('layouts.app')
@section('title', $student->user?->name . ' · ' . institution_name())
@section('content')
<div class="space-y-6">
<x-page-header eyebrow="Student record" :title="$student->user?->name" :subtitle="$student->student_id . ' · ' . ($student->department?->name ?? 'No department') . ' · Level ' . $student->year">
    <a href="{{ route($prefix . '.students') }}" class="btn-ghost"><x-icon name="arrow-left" class="h-4 w-4" /> All students</a>
</x-page-header>
<section aria-label="Summary" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
    <x-stat label="CGPA" :value="$cgpa !== null ? number_format($cgpa, 2) : '—'" icon="trending-up" />
    <x-stat label="Attendance" :value="$attendance['percentage'] !== null ? $attendance['percentage'] . '%' : '—'" icon="clipboard-check" />
    <x-stat label="Registered courses" :value="(string) $student->enrollments->where('status', 'enrolled')->count()" icon="book-open" />
    <x-stat label="Status" :value="ucfirst($student->enrollment_status ?? 'active')" icon="user-check" />
</section>
@if($canEdit)
<form method="POST" action="{{ route('department.officer.students.update', $student) }}" class="card">@csrf @method('PUT')
    <div class="card-header"><h2 class="card-title">Update record</h2></div>
    <div class="card-body field-grid lg:grid-cols-3">
        <div><label class="form-label" for="s-year">Level</label><select id="s-year" name="year" class="form-input">@foreach(range(1, 7) as $y)<option value="{{ $y }}" @selected((int) $student->year === $y)>{{ $y }}00 level</option>@endforeach</select></div>
        <div><label class="form-label" for="s-prog">Programme</label><select id="s-prog" name="programme_id" class="form-input"><option value="">None</option>@foreach($programmes as $p)<option value="{{ $p->id }}" @selected($student->programme_id === $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div><label class="form-label" for="s-phone">Phone</label><input id="s-phone" name="phone" value="{{ old('phone', $student->user?->phone) }}" class="form-input"></div>
    </div>
    <div class="card-body pt-0"><button class="btn-primary">Save changes</button></div>
</form>
@endif
<section class="card" aria-labelledby="reg-h"><div class="card-header"><h2 id="reg-h" class="card-title">Course registrations</h2></div>
@if($student->enrollments->isEmpty())<div class="card-body"><x-empty title="No registrations" icon="book-open" class="border-0" /></div>@else
<div class="table-wrap"><table class="data-table"><thead><tr><th scope="col">Course</th><th scope="col">Session · term</th><th scope="col">Status</th></tr></thead><tbody>
@foreach($student->enrollments as $e)<tr><td>{{ $e->course?->code }} {{ $e->course?->name }}</td><td>{{ $e->academic_year }} · {{ $e->semester }}</td><td><x-status-badge :status="$e->status" /></td></tr>@endforeach
</tbody></table></div>@endif
</section>
</div>
@endsection
