@extends('layouts.app')
@section('title', 'Edit ' . $university->name . ' · ' . brand_name())
@php($breadcrumbs = ['Institutions' => route('superadmin.universities'), $university->name => null])
@section('content')
<div class="max-w-3xl space-y-6">
    <x-page-header eyebrow="Institution" :title="$university->name" :subtitle="$university->code . ' · ' . ucfirst($university->status ?? 'active')">
        <a href="{{ route('superadmin.universities.setup', $university) }}" class="btn-secondary"><x-icon name="sliders-horizontal" class="h-4 w-4" /> Academic setup</a>
    </x-page-header>
    <form method="POST" action="{{ route('superadmin.universities.update', $university) }}" class="space-y-6">
        @csrf @method('PUT')
        @include('admin.universities._form')
        <div class="flex flex-wrap gap-3"><button type="submit" class="btn-primary">Save changes</button><a href="{{ route('superadmin.universities') }}" class="btn-ghost">Cancel</a></div>
    </form>

    <section class="rounded-[var(--ona-radius)] border border-danger-100 bg-white p-5" aria-labelledby="danger-h" x-data="{ confirming: false }">
        <h2 id="danger-h" class="card-title text-danger-700">Delete institution</h2>
        <p class="mt-1 text-sm text-ink-muted">Removes the institution record. To pause access while keeping its data, set the status to Suspended instead.</p>
        <button type="button" class="btn-secondary btn-sm mt-4 !text-danger-700" x-show="!confirming" @click="confirming = true">Delete {{ $university->name }}…</button>
        <form method="POST" action="{{ route('superadmin.universities.destroy', $university) }}" class="mt-4 flex flex-wrap items-center gap-3" x-show="confirming" x-cloak>
            @csrf @method('DELETE')
            <p class="text-sm font-medium text-danger-700">This can't be undone.</p>
            <button type="submit" class="btn-danger btn-sm">Delete permanently</button>
            <button type="button" class="btn-ghost btn-sm" @click="confirming = false">Cancel</button>
        </form>
    </section>
</div>
@endsection
