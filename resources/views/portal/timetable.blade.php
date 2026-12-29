@extends('layouts.app')
@section('title', $title)
@php($breadcrumbs = ['Timetable' => null])
@section('content')
<x-page-header eyebrow="Timetable" :title="$title" subtitle="Weekly classes and scheduled examinations for registered courses in {{ $year }}." />
@include('portal.partials.week', ['grid' => $grid, 'exams' => $exams, 'classCount' => $classCount])
@endsection
