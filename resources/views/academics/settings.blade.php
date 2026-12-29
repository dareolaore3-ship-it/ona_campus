@extends('layouts.app')
@section('title', 'Institution rules · ' . institution_name())
@php($breadcrumbs = ['Academics' => route('universityadmin.academics'), 'Rules & settings' => null])
@section('content')
<x-page-header eyebrow="Institution" title="Rules & settings" subtitle="These rules are enforced by the server for everyone at your institution. Changes are recorded in the audit log." />
<form method="POST" action="{{ route('universityadmin.academics.settings.update') }}" class="grid gap-6 lg:grid-cols-2">
    @csrf @method('PUT')
    @include('academics.partials.settings-fields', ['institution' => $institution])
    <div class="lg:col-span-2"><button class="btn-primary">Save settings</button></div>
</form>
@endsection
