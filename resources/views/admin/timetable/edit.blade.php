@extends('layouts.app')
@section('title', 'Edit timetable entry · ' . institution_name())
@section('content')
<x-page-header eyebrow="Timetable" title="Edit {{ $entry->course?->code }} slot" subtitle="Saving checks for clashes again and tells the lecturer and registered students what changed.">
    <a href="{{ route('universityadmin.timetable', ['academic_year' => $entry->academic_year]) }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Back to timetable</a>
</x-page-header>
@error('timetable')
    <div class="alert-danger mb-6" role="alert"><x-icon name="circle-alert" class="h-5 w-5 shrink-0" /><ul class="space-y-1">@foreach($errors->get('timetable') as $message)<li>{{ $message }}</li>@endforeach</ul></div>
@enderror
<form method="POST" action="{{ route('universityadmin.timetable.update', $entry) }}" class="card">
    @csrf @method('PUT')
    <div class="card-body">@include('admin.timetable._fields', ['entry' => $entry])</div>
    <div class="flex flex-wrap justify-between gap-3 border-t border-line px-5 py-4">
        <button class="btn-primary" type="submit">Save changes</button>
    </div>
</form>
<form method="POST" action="{{ route('universityadmin.timetable.destroy', $entry) }}" class="mt-4" onsubmit="return confirm('Remove this slot?')">@csrf @method('DELETE')<button class="btn-ghost text-danger-700" type="submit"><x-icon name="trash-2" class="h-4 w-4" /> Remove this slot</button></form>
@endsection
