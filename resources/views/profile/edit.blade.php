@extends('layouts.app')
@section('title', 'Account · ' . institution_name())
@section('content')
<div class="page-header"><div><h1 class="page-title">Account</h1><p class="page-subtitle">Your sign-in details, password and personal data.</p></div></div>
<div class="max-w-3xl space-y-6">
    <section class="card p-6">@include('profile.partials.update-profile-information-form')</section>
    <section class="card p-6">@include('profile.partials.update-password-form')</section>
    @include('profile.partials.privacy-data')
    @if(auth()->user()->hasAnyRole([\App\Models\Role::PARENT, \App\Models\Role::COMMUNITY_USER]))
        <section class="card p-6">@include('profile.partials.delete-user-form')</section>
    @else
        <section class="card p-6"><h2 class="text-base font-bold text-secondary-900">Closing your account</h2><p class="mt-1 text-sm leading-6 text-secondary-600">Your account holds institutional records, so it can only be closed by your institution's administrator.</p>@error('password', 'userDeletion')<p class="form-error">{{ $message }}</p>@enderror</section>
    @endif
</div>
@endsection
