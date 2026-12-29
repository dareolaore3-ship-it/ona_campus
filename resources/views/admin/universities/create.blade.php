@extends('layouts.app')
@section('title', 'Add institution · ' . brand_name())
@php($breadcrumbs = ['Institutions' => route('superadmin.universities'), 'Add institution' => null])
@section('content')
<div class="max-w-3xl space-y-6">
    <x-page-header eyebrow="Platform" title="Add an institution" subtitle="After saving, choose its grading scale and rules from Academic setup." />
    <form method="POST" action="{{ route('superadmin.universities.store') }}" class="space-y-6">
        @csrf
        @include('admin.universities._form')
        <div class="flex flex-wrap gap-3"><button type="submit" class="btn-primary">Create institution</button><a href="{{ route('superadmin.universities') }}" class="btn-ghost">Cancel</a></div>
    </form>
</div>
@endsection
