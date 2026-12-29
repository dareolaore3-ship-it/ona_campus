@extends('layouts.app')
@section('title', 'Timetable · ' . institution_name())
@section('content')
<x-page-header eyebrow="Teaching" title="My teaching timetable" subtitle="Slots allocated to you for {{ $year }}, with exam sittings for your courses.">
    <a href="{{ route('lecturer.registers') }}" class="btn-primary"><x-icon name="clipboard-check" class="h-4 w-4" /> Take attendance</a>
</x-page-header>
@include('portal.partials.week', ['grid' => $grid, 'exams' => $exams, 'classCount' => $classCount, 'showLecturer' => false])
@endsection
