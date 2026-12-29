@extends('layouts.app')
@section('title', 'Timetable · ' . institution_name())
@section('content')
<x-page-header eyebrow="Timetable" title="My timetable" subtitle="Classes and examinations for the courses you are registered for in {{ $year }}.">
    <a href="{{ route('calendar') }}" class="btn-secondary"><x-icon name="calendar-days" class="h-4 w-4" /> Academic calendar</a>
</x-page-header>
@include('portal.partials.week', ['grid' => $grid, 'exams' => $exams, 'classCount' => $classCount])
@endsection
