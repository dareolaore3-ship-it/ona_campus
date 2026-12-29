@extends('layouts.app')
@section('title', 'Edit ' . $course->code . ' · ' . institution_name())
@php($breadcrumbs = ['Courses' => route('universityadmin.courses'), $course->code => null])
@section('content')
<x-page-header eyebrow="Academic catalogue" :title="'Edit ' . $course->code" :subtitle="$course->name">
    <a href="{{ route('universityadmin.courses.show', $course) }}" class="btn-secondary">Requirements & registrations</a>
</x-page-header>
<form method="POST" action="{{ route('universityadmin.courses.update', $course) }}" class="fieldset grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @csrf @method('PUT')
    @include('admin.courses._fields', ['course' => $course])
    <div class="flex gap-2 sm:col-span-2 lg:col-span-3"><button class="btn-primary" type="submit">Save changes</button><a href="{{ route('universityadmin.courses') }}" class="btn-ghost">Cancel</a></div>
</form>
@endsection
