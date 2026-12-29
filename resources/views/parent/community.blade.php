@extends('layouts.app')
@section('title', 'Community · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header"><h1 class="page-title">Parent Community</h1><p class="page-subtitle">Connect with other parents</p></div>
    <div class="card p-8 text-center">
        <p class="text-secondary-500">Visit the <a href="{{ route('community.index') }}" class="text-primary-600 hover:underline">main community page</a> to browse all discussions.</p>
    </div>
</div>
@endsection
