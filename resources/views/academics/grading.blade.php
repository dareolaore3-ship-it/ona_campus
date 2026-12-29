@extends('layouts.app')
@section('title', 'Grading policy · ' . institution_name())
@php($breadcrumbs = ['Academics' => route('universityadmin.academics'), 'Grading' => null])
@section('content')
<x-page-header eyebrow="Academics" title="Grading policy" subtitle="Bands, grade points and the split between continuous assessment and examination. GPA and CGPA use the grade points recorded when each result was graded." />

@if($scales->isEmpty())
    <div class="alert-warning mb-6"><x-icon name="triangle-alert" class="h-5 w-5 shrink-0" /><span>No grading scale yet. Results entered through the old form use the platform's legacy 4-point bands until you create one. Lecturer gradebooks need a scale.</span></div>
@endif

<form method="POST" action="{{ route('universityadmin.grading.store') }}" class="card mb-8 flex flex-col gap-4 p-5 sm:flex-row sm:items-end">
    @csrf
    <div class="flex-1"><label class="form-label" for="preset">Start from a preset</label>
        <select id="preset" name="preset" class="form-input">@foreach($presets as $key => $preset)<option value="{{ $key }}">{{ $preset['name'] }}</option>@endforeach</select>
        <p class="form-help">Every band stays editable afterwards.</p></div>
    @if($scales->isNotEmpty())<label class="flex items-center gap-2 text-sm sm:mb-6"><input type="checkbox" name="make_default" value="1" class="form-check"> Make it the default</label>@endif
    <button class="btn-primary sm:mb-6">Create scale</button>
</form>

@foreach($scales as $scale)
    <section class="card mb-6" x-data="{ bands: @js($scale->bands->map(fn ($b) => ['grade' => $b->grade, 'min_score' => $b->min_score, 'max_score' => $b->max_score, 'points' => $b->points, 'remark' => $b->remark])->values()) }" aria-label="{{ $scale->name }}">
        <div class="card-header">
            <div><h2 class="card-title">{{ $scale->name }}</h2><p class="text-xs text-ink-muted">CA {{ $scale->ca_max }} + Exam {{ $scale->exam_max }} · max {{ $scale->max_point }} points · pass from {{ $scale->pass_point }}</p></div>
            @if($scale->is_default)<span class="badge-success">Default</span>@else
                <form method="POST" action="{{ route('universityadmin.grading.default', $scale) }}">@csrf<button class="btn-secondary btn-sm">Make default</button></form>@endif
        </div>
        <form method="POST" action="{{ route('universityadmin.grading.update', $scale) }}" class="card-body space-y-5">
            @csrf @method('PUT')
            <div class="grid gap-4 sm:grid-cols-5">
                <div class="sm:col-span-2"><label class="form-label" for="n-{{ $scale->id }}">Name</label><input id="n-{{ $scale->id }}" name="name" class="form-input" value="{{ $scale->name }}" required></div>
                <div><label class="form-label" for="mp-{{ $scale->id }}">Max point</label><input id="mp-{{ $scale->id }}" name="max_point" type="number" step="0.01" class="form-input" value="{{ $scale->max_point }}" required></div>
                <div><label class="form-label" for="ca-{{ $scale->id }}">CA max</label><input id="ca-{{ $scale->id }}" name="ca_max" type="number" class="form-input" value="{{ $scale->ca_max }}" required></div>
                <div><label class="form-label" for="ex-{{ $scale->id }}">Exam max</label><input id="ex-{{ $scale->id }}" name="exam_max" type="number" class="form-input" value="{{ $scale->exam_max }}" required></div>
                <div><label class="form-label" for="pp-{{ $scale->id }}">Pass point</label><input id="pp-{{ $scale->id }}" name="pass_point" type="number" step="0.01" class="form-input" value="{{ $scale->pass_point }}" required></div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Grade</th><th>From</th><th>To</th><th>Points</th><th>Remark</th><th><span class="sr-only">Remove</span></th></tr></thead>
                    <tbody>
                        <template x-for="(band, i) in bands" :key="i">
                            <tr>
                                <td><input class="form-input !min-h-8 w-20" :name="`bands[${i}][grade]`" x-model="band.grade" required aria-label="Grade"></td>
                                <td><input class="form-input !min-h-8 w-24" type="number" step="0.01" :name="`bands[${i}][min_score]`" x-model="band.min_score" required aria-label="Lowest score"></td>
                                <td><input class="form-input !min-h-8 w-24" type="number" step="0.01" :name="`bands[${i}][max_score]`" x-model="band.max_score" required aria-label="Highest score"></td>
                                <td><input class="form-input !min-h-8 w-24" type="number" step="0.01" :name="`bands[${i}][points]`" x-model="band.points" required aria-label="Grade points"></td>
                                <td><input class="form-input !min-h-8" :name="`bands[${i}][remark]`" x-model="band.remark" aria-label="Remark"></td>
                                <td><button type="button" class="btn-ghost btn-sm" @click="bands.splice(i, 1)" aria-label="Remove band"><x-icon name="x" class="h-4 w-4" /></button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="btn-secondary btn-sm" @click="bands.push({ grade: '', min_score: 0, max_score: 0, points: 0, remark: '' })"><x-icon name="plus" class="h-4 w-4" /> Add band</button>
                <button class="btn-primary btn-sm">Save scale</button>
            </div>
            <p class="form-help">Bands must cover 0–100 without gaps or overlaps. Saving re-grades only results graded from now on; published results change only through approved corrections.</p>
        </form>
    </section>
@endforeach
@endsection
