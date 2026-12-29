@extends('layouts.marketing')
@section('title', 'Academics · ' . $institution->name)
@include('institutions._chrome')
@section('content')
@php($school = $institution->isSchool())
@include('institutions._head', ['eyebrow' => 'Academics', 'title' => $school ? 'Sections, classes and subjects' : 'Faculties, departments and courses', 'lead' => $departments->count() . ' ' . \Illuminate\Support\Str::plural($school ? 'section' : 'department', $departments->count()) . ', ' . $courseCount . ' active ' . \Illuminate\Support\Str::plural('course', $courseCount) . ' in the current catalogue.', 'photo' => $photo])

<section class="mk-section pt-12" x-data="{ q: '' }">
    <div class="mk-container">
        @if($departments->isEmpty())
            <x-empty title="The academic catalogue is being prepared" icon="layers">Departments and courses appear here once the institution publishes them.</x-empty>
        @else
        <div class="relative mb-10 max-w-md"><label for="ac-search" class="sr-only">Search departments and courses</label><x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" /><input id="ac-search" x-model="q" type="search" class="form-input !pl-9" placeholder="Search a department, programme or course code"></div>
        @php($groups = $faculties->map(fn ($f) => ['name' => $f->name, 'description' => $f->description ?? null, 'departments' => $byFaculty->get($f->id, collect())])->filter(fn ($g) => $g['departments']->isNotEmpty()))
        @if($byFaculty->has(0))@php($groups->push(['name' => $faculties->isEmpty() ? null : 'Other departments', 'description' => null, 'departments' => $byFaculty->get(0)]))@endif
        @foreach($groups as $group)
            <section class="mb-14" aria-label="{{ $group['name'] ?? 'Departments' }}">
                @if($group['name'])<h2 class="border-b border-ink pb-3 font-display text-2xl font-semibold text-ink">{{ $group['name'] }}</h2>@endif
                <div class="divide-y divide-line">
                    @foreach($group['departments'] as $department)
                        @php($deptCourses = $courses->get($department->id, collect()))
                        @php($deptProgrammes = $programmes->get($department->id, collect()))
                        <details class="group py-5" x-show="!q || @js(\Illuminate\Support\Str::lower($department->name . ' ' . $department->code . ' ' . $deptCourses->map(fn ($c) => $c->code . ' ' . $c->name)->join(' ') . ' ' . $deptProgrammes->pluck('name')->join(' '))).includes(q.toLowerCase())">
                            <summary class="flex cursor-pointer list-none items-start justify-between gap-6">
                                <span><span class="font-display text-xl font-semibold text-ink">{{ $department->name }}</span>@if($department->code)<span class="ml-2 text-sm text-ink-muted">{{ $department->code }}</span>@endif
                                    <span class="mt-1 block text-sm text-ink-muted">{{ $deptProgrammes->count() }} {{ \Illuminate\Support\Str::plural('programme', $deptProgrammes->count()) }} · {{ $deptCourses->count() }} {{ \Illuminate\Support\Str::plural('course', $deptCourses->count()) }}</span></span>
                                <x-icon name="chevron-down" class="mt-1 h-5 w-5 shrink-0 text-ink-muted transition group-open:rotate-180" />
                            </summary>
                            <div class="mt-5 grid gap-8 lg:grid-cols-[1fr_1.4fr]">
                                <div>
                                    @if($department->description)<p class="text-sm leading-6 text-ink-soft">{{ $department->description }}</p>@endif
                                    @if($deptProgrammes->isNotEmpty())
                                        <p class="site-meta mt-4">Programmes</p>
                                        <ul class="mt-2 space-y-2 text-sm" role="list">@foreach($deptProgrammes as $p)<li><span class="font-medium text-ink">{{ $p->name }}</span> <span class="text-ink-muted">{{ collect([$p->award, $p->duration_years ? $p->duration_years . ' yrs' : null])->filter()->join(' · ') }}</span>@if($p->admissions_open && $admissionsOpen) <a href="{{ route('institutions.apply', [$institution->slug, 'programme' => $p->id]) }}" class="link ml-1">Apply</a>@endif</li>@endforeach</ul>
                                    @endif
                                </div>
                                @if($deptCourses->isNotEmpty())
                                    <div class="table-wrap"><table class="data-table"><caption class="sr-only">Courses in {{ $department->name }}</caption><thead><tr><th scope="col">Code</th><th scope="col">Course</th><th scope="col" class="num">Units</th><th scope="col">Level</th></tr></thead><tbody>
                                        @foreach($deptCourses as $c)<tr><td class="whitespace-nowrap font-medium text-ink">{{ $c->code }}</td><td>{{ $c->name }}</td><td class="num">{{ $c->credits }}</td><td class="whitespace-nowrap">{{ $school ? 'Class' : 'Level' }} {{ $c->year }}{{ $school ? '' : '00' }} · S{{ $c->semester }}</td></tr>@endforeach
                                    </tbody></table></div>
                                @else
                                    <p class="text-sm text-ink-muted">Course list not published yet.</p>
                                @endif
                            </div>
                        </details>
                    @endforeach
                </div>
            </section>
        @endforeach
        @endif
    </div>
</section>
@endsection
