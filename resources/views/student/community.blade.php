@extends('layouts.app')
@section('title', 'Community · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div><h1 class="page-title">Student Community</h1><p class="page-subtitle">Connect with peers</p></div>
        <a href="{{ route('community.create') }}" class="btn-primary btn-sm self-start">New Discussion</a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
        @foreach($categories as $cat)
            <a href="{{ route('community.index', ['category' => $cat]) }}" class="card card-hover p-3 text-center">
                <p class="text-sm font-medium text-secondary-700 capitalize">{{ $cat }}</p>
            </a>
        @endforeach
    </div>
    <div class="card p-8 text-center">
        <p class="text-secondary-500">Visit the <a href="{{ route('community.index') }}" class="text-primary-600 hover:underline">main community page</a> to browse all discussions.</p>
    </div>
</div>
@endsection
