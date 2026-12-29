@extends('layouts.app')
@section('title', 'Academic setup · ' . $university->name)
@php($breadcrumbs = ['Institutions' => route('superadmin.universities'), $university->name => route('superadmin.universities.edit', $university), 'Academic setup' => null])
@section('content')
<div class="space-y-8">
    <x-page-header eyebrow="Institution" :title="'Academic setup · ' . $university->name" subtitle="Choose the grading scale and the rules the server enforces for this institution. Every change is written to the audit log.">
        <a href="{{ route('superadmin.universities.edit', $university) }}" class="btn-secondary">Institution details</a>
    </x-page-header>

    <section class="card" aria-labelledby="grading-h">
        <div class="card-header"><h2 id="grading-h" class="card-title">Grading scale</h2></div>
        <div class="card-body space-y-5">
            @if($scales->isEmpty())
                <div class="alert-warning"><x-icon name="triangle-alert" class="h-5 w-5 shrink-0" /><span>No grading scale yet. Results use the platform's legacy 4.0 bands, and lecturer gradebooks stay unavailable until a scale exists.</span></div>
            @else
                <ul class="divide-y divide-line rounded-md border border-line" role="list">
                    @foreach($scales as $scale)
                        <li class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0"><p class="font-medium text-ink">{{ $scale->name }}</p><p class="text-xs text-ink-muted">CA {{ $scale->ca_max }} + exam {{ $scale->exam_max }} · {{ rtrim(rtrim(number_format((float) $scale->max_point, 2), '0'), '.') }}-point · {{ $scale->bands_count }} bands</p></div>
                            @if($scale->is_default)
                                <span class="badge-success w-fit">Default</span>
                            @else
                                <form method="POST" action="{{ route('superadmin.universities.grading.default', [$university, $scale->id]) }}">@csrf<button class="btn-secondary btn-sm">Make default</button></form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
            <form method="POST" action="{{ route('superadmin.universities.grading.store', $university) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="flex-1">
                    <label class="form-label" for="preset">Add a scale from a preset</label>
                    <select id="preset" name="preset" class="form-input" aria-describedby="preset-help">@foreach($presets as $key => $preset)<option value="{{ $key }}">{{ $preset['name'] }}</option>@endforeach</select>
                    <p id="preset-help" class="form-help">The new scale becomes the default. The institution's administrator can fine-tune bands from their Grading page; results already graded keep their grade points.</p>
                    @error('preset')<p class="form-error" role="alert">{{ $message }}</p>@enderror
                </div>
                <button class="btn-primary sm:mb-[1.6rem]"><x-icon name="plus" class="h-4 w-4" /> Add scale</button>
            </form>
        </div>
    </section>

    <section aria-labelledby="rules-h" class="space-y-4">
        <h2 id="rules-h" class="font-display text-xl font-semibold text-ink">Rules &amp; settings</h2>
        @if($errors->any() && ! $errors->has('preset'))<div class="alert-danger" role="alert"><x-icon name="circle-alert" class="h-5 w-5 shrink-0" /><span>Some settings were not saved. Check the highlighted fields.</span></div>@endif
        <form method="POST" action="{{ route('superadmin.universities.settings.update', $university) }}" class="grid gap-6 lg:grid-cols-2">
            @csrf @method('PUT')
            @include('academics.partials.settings-fields', ['institution' => $university])
            <div class="lg:col-span-2"><button class="btn-primary">Save settings</button></div>
        </form>
    </section>
</div>
@endsection
