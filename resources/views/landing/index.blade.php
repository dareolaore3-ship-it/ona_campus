@extends('layouts.marketing')
@section('title', brand_name() . ' — The campus platform for universities, polytechnics and schools')
@section('meta_description', 'Admissions, course registration, attendance, results and CGPA, fees, parent access and alumni in one secure platform for each institution.')

@section('content')
{{-- Hero --------------------------------------------------------------- --}}
<section class="relative overflow-hidden border-b border-line">
    <div class="mk-pattern pointer-events-none absolute inset-y-0 right-0 hidden w-[46%] lg:block" aria-hidden="true"></div>
    <div class="mk-container relative grid gap-14 pb-16 pt-14 sm:pt-20 lg:grid-cols-[1.08fr_.92fr] lg:items-center lg:pb-24">
        <div class="motion-stagger">
            <p class="mk-eyebrow">For universities, polytechnics, colleges and schools</p>
            <h1 class="mk-h1 mt-6 lg:!text-[4.35rem]">One campus record, from <em class="font-normal italic text-primary-700">application</em> to <em class="font-normal italic text-accent-600">alumni</em>.</h1>
            <p class="mk-lead">{{ brand_name() }} runs the academic year for your institution: admissions, course registration, attendance, results and CGPA, fees and receipts, with parents kept informed only when students consent.</p>
            <div class="mt-9 flex flex-wrap items-center gap-3">
                <a href="{{ route('contact') }}" class="btn-primary btn-lg">Request a demo <x-icon name="arrow-right" class="h-4 w-4" /></a>
                <a href="{{ route('features') }}" class="btn-secondary btn-lg">See every module</a>
            </div>
            <p class="mt-6 text-sm text-ink-muted">Student, parent or staff member? <a href="{{ route('login') }}" class="link">Sign in to your institution</a> · Applicant? <a href="{{ route('admissions.track') }}" class="link">Track your application</a></p>
        </div>

        {{-- Product composition: real interface patterns, filled with clearly labelled sample data. --}}
        <figure class="relative mx-auto w-full max-w-[34rem] sm:pb-28" aria-labelledby="hero-fig">
            <figcaption id="hero-fig" class="sr-only">Illustration of three Ona Campus screens with sample data: a lecturer's gradebook, a class register and a verified fee receipt.</figcaption>
            <div class="reveal relative rounded-xl border border-line bg-white p-5 shadow-[0_30px_60px_-30px_rgba(11,22,48,.35)]">
                <div class="flex items-center justify-between">
                    <div><p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-accent-600">Gradebook · sample</p><p class="font-display text-lg font-semibold">CSC 201 Data Structures</p></div>
                    <span class="badge-info">Submitted</span>
                </div>
                <table class="mt-4 w-full text-left text-sm" aria-hidden="true">
                    <thead class="text-[10px] uppercase tracking-wider text-ink-muted"><tr><th class="pb-2 font-semibold">Student</th><th class="pb-2 text-right font-semibold">CA /30</th><th class="pb-2 text-right font-semibold">Exam /70</th><th class="pb-2 text-right font-semibold">Grade</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        <tr><td class="py-2">Student A</td><td class="py-2 text-right tabular-nums">24</td><td class="py-2 text-right tabular-nums">51</td><td class="py-2 text-right font-semibold text-primary-700">A</td></tr>
                        <tr><td class="py-2">Student B</td><td class="py-2 text-right tabular-nums">19</td><td class="py-2 text-right tabular-nums">44</td><td class="py-2 text-right font-semibold">B</td></tr>
                        <tr><td class="py-2">Student C</td><td class="py-2 text-right tabular-nums">15</td><td class="py-2 text-right tabular-nums">37</td><td class="py-2 text-right font-semibold">C</td></tr>
                    </tbody>
                </table>
                
            </div>
            <div class="reveal absolute bottom-0 -left-6 hidden w-60 rounded-xl border border-line bg-white p-4 shadow-[0_24px_50px_-28px_rgba(11,22,48,.4)] sm:block" style="transition-delay:120ms">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-ink-muted">Register · sample</p>
                <div class="mt-3 grid grid-cols-6 gap-1.5" aria-hidden="true">
                    @foreach(['p','p','l','p','a','p','p','e','p','p','p','l'] as $s)
                        <span class="h-5 rounded-sm {{ ['p' => 'bg-primary-600', 'l' => 'bg-primary-300', 'a' => 'bg-accent-400', 'e' => 'bg-paper-deep'][$s] }}"></span>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-ink-soft">Mark a whole class in one go. Corrections keep a reason.</p>
            </div>
            <div class="reveal absolute -right-6 bottom-6 hidden w-56 rounded-xl bg-ink p-4 text-white shadow-[0_24px_50px_-28px_rgba(11,22,48,.6)] sm:block" style="transition-delay:220ms">
                <div class="flex items-center gap-2 text-xs text-white/70"><x-icon name="badge-check" class="h-4 w-4 text-accent-300" /> Payment verified</div>
                <p class="mt-2 font-display text-2xl font-semibold">Receipt issued</p>
                <p class="mt-1 text-xs text-white/60">Balances move only after the bursary confirms the bank reference.</p>
            </div>
        </figure>
    </div>
</section>

{{-- Institution types ---------------------------------------------------- --}}
<section aria-label="Institution types" class="border-b border-line bg-white">
    <div class="mk-container flex flex-wrap items-center gap-x-8 gap-y-3 py-6 text-sm text-ink-muted">
        <span class="font-semibold text-ink">Shaped for</span>
        @foreach(\App\Models\University::TYPES as $label)<span class="inline-flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-accent-500" aria-hidden="true"></span>{{ $label }}</span>@endforeach
    </div>
</section>

{{-- The academic year, end to end ---------------------------------------- --}}
<section class="mk-section">
    <div class="mk-container">
        <div class="grid gap-6 lg:grid-cols-[.8fr_1.2fr] lg:items-end">
            <div><p class="mk-eyebrow">The academic year, end to end</p><h2 class="mk-h2 mt-4">Every step a student takes, handled in one system.</h2></div>
            <p class="text-[1.0625rem] leading-8 text-ink-muted">Each step hands over to the next. An admitted applicant becomes a student with a number, registers for eligible courses, is taught and marked present, assessed against your grading policy, and billed fairly, with every sensitive change on the audit trail.</p>
        </div>
        @php($journey = [
            ['user-plus', 'Admit', 'Online applications with documents, a reference number to track progress, review, decisions and admission letters.'],
            ['list-checks', 'Register', 'Students register only for courses they are eligible for: prerequisites passed, credit limit respected, optional approval.'],
            ['clipboard-check', 'Teach & attend', 'Lecturers open a register, mark the class, and see who is falling below your attendance threshold.'],
            ['notebook-pen', 'Assess', 'CA and examination scores against your own bands. Submitted results lock until they are reviewed and approved.'],
            ['award', 'Publish', 'Students see results, GPA and CGPA when you publish. Corrections need a second officer and are logged.'],
            ['wallet', 'Bill & receipt', 'Invoices from fee structures, scholarships and discounts, and receipts issued only after verification.'],
        ])
        <ol class="mt-14 grid gap-px overflow-hidden rounded-xl border border-line bg-line sm:grid-cols-2 lg:grid-cols-3" role="list">
            @foreach($journey as $i => [$icon, $title, $text])
                <li class="reveal group bg-white p-7 transition-colors hover:bg-paper" style="transition-delay: {{ $i * 60 }}ms">
                    <div class="flex items-center justify-between"><span class="mk-index">{{ sprintf('%02d', $i + 1) }}</span><span class="text-primary-700 transition-transform duration-300 group-hover:-translate-y-0.5"><x-icon :name="$icon" class="h-6 w-6" /></span></div>
                    <h3 class="mt-8 font-display text-2xl font-semibold">{{ $title }}</h3>
                    <p class="mt-2 text-[0.9375rem] leading-7 text-ink-muted">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>


{{-- Campus photography (licensed, credited; illustrative only) ------------ --}}
@php($band = [\App\Support\CampusPhotos::one('lecture'), \App\Support\CampusPhotos::one('library'), \App\Support\CampusPhotos::one('graduation')])
<section class="border-t border-line bg-white py-16 sm:py-20" aria-labelledby="campus-band">
    <div class="mk-container">
        <div class="grid gap-6 lg:grid-cols-[.8fr_1.2fr] lg:items-end">
            <div><p class="mk-eyebrow">Made for campuses like these</p><h2 id="campus-band" class="mk-h2 mt-4">From the lecture hall to the graduation ground.</h2></div>
            <p class="text-[1.0625rem] leading-8 text-ink-muted">Built around how Nigerian universities, polytechnics, colleges and schools actually run: sessions and semesters, CA and examination scores, departmental approval and bursary verification.</p>
        </div>
        <div class="mt-12 grid gap-4 md:grid-cols-[1.3fr_1fr_1fr]">
            @foreach($band as $i => $photo)
                @include('institutions._figure', ['photo' => $photo, 'class' => ($i === 0 ? 'aspect-[4/3] md:aspect-auto md:h-[26rem]' : 'aspect-[4/3] md:aspect-auto md:h-[26rem]') . ' reveal'])
            @endforeach
        </div>
        <p class="mt-3 text-xs text-ink-muted">Illustrative photographs from Wikimedia Commons; the institutions pictured do not endorse or use {{ brand_name() }}.</p>
    </div>
</section>

{{-- Roles ------------------------------------------------------------------ --}}
@php($roles = [
    'Students' => ['Register for eligible courses and see why a course is blocked', 'Timetable, attendance percentages and alerts', 'Published results, GPA, CGPA and a downloadable statement of result', 'Invoices, payment submission and receipts'],
    'Parents' => ['Request access with the student ID; the student decides', 'Academic progress, attendance and timetables for each linked child', 'Fee statements, payment history and receipts', 'Announcements and a channel to the school'],
    'Lecturers' => ['Allocated courses and class lists', 'Attendance registers with audited corrections', 'Gradebook with live totals, submit for approval', 'Timetable and examination schedule'],
    'Registry' => ['Applications, documents and decisions', 'Enrolment with automatic student numbers', 'Registration approvals', 'Promotion, transfer, withdrawal and graduation records'],
    'Bursary' => ['Fee categories and structures by programme, department and level', 'Invoices issued in bulk, safely re-runnable', 'Verify or reject submitted payments with a reason', 'Outstanding balances and CSV reports'],
    'Administrators' => ['Faculties, departments, programmes, sessions and terms', 'Grading policy, credit limits and attendance threshold', 'Results review, publication and corrections', 'Audit log of sensitive actions'],
])
<section class="mk-section border-y border-line bg-white" x-data="{ tab: 'Students' }">
    <div class="mk-container">
        <div class="max-w-2xl"><p class="mk-eyebrow">One record, the right view</p><h2 class="mk-h2 mt-4">Each person sees what their role allows. Nothing more.</h2></div>
        <div class="mt-10 grid gap-8 lg:grid-cols-[16rem_1fr]">
            <div class="tabs flex-row lg:flex-col lg:border-b-0 lg:border-l" role="tablist" aria-label="Roles">
                @foreach(array_keys($roles) as $role)
                    <button type="button" role="tab" id="tab-{{ \Illuminate\Support\Str::slug($role) }}" :aria-selected="(tab === '{{ $role }}').toString()" aria-controls="panel-roles" @click="tab = '{{ $role }}'"
                        class="tab text-left lg:-ml-px lg:border-b-0 lg:border-l-2 lg:px-5 lg:py-3" :class="tab === '{{ $role }}' && 'active'">{{ $role }}</button>
                @endforeach
            </div>
            <div id="panel-roles" role="tabpanel" class="min-h-[14rem]">
                @foreach($roles as $role => $items)
                    <ul x-show="tab === '{{ $role }}'" @if(! $loop->first) x-cloak @endif x-transition.opacity.duration.250ms class="grid gap-4 sm:grid-cols-2" role="list">
                        @foreach($items as $item)
                            <li class="flex gap-3 rounded-lg border border-line bg-paper/50 p-5 text-[0.9375rem] leading-6"><x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-primary-700" />{{ $item }}</li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- Trust -------------------------------------------------------------------- --}}
<section class="mk-section">
    <div class="mk-container grid gap-12 lg:grid-cols-[.9fr_1.1fr]">
        <div class="reveal">
            <p class="mk-eyebrow">Built for sensitive records</p>
            <h2 class="mk-h2 mt-4">Education records deserve more than a password.</h2>
            <p class="mk-lead">Access is checked on the server for every request. Each institution's records are isolated from every other institution on the platform, and the actions that matter are written to an audit log.</p>
        </div>
        <dl class="grid gap-px overflow-hidden rounded-xl border border-line bg-line sm:grid-cols-2">
            @foreach([
                ['building-2', 'Institution isolation', 'Changing an ID in a URL or form cannot reach another institution\'s students, results or fees.'],
                ['heart-handshake', 'Consent for parents', 'Students approve and can revoke guardian access. Nothing is visible before approval.'],
                ['scroll-text', 'Audit trail', 'Result approvals, corrections, attendance changes, payment decisions and settings are logged.'],
                ['lock', 'NDPA 2023 minded', 'Data export for every user, private document storage and synthetic demo data only.'],
            ] as [$icon, $title, $text])
                <div class="reveal bg-white p-6"><dt class="flex items-center gap-3 font-semibold"><span class="mk-icon"><x-icon :name="$icon" /></span>{{ $title }}</dt><dd class="mt-3 text-sm leading-6 text-ink-muted">{{ $text }}</dd></div>
            @endforeach
        </dl>
    </div>
</section>

@if($institutions->isNotEmpty())
<section class="mk-section border-t border-line bg-white">
    <div class="mk-container">
        <p class="mk-eyebrow">Institution pages</p>
        <h2 class="mk-h2 mt-4">Explore institutions on {{ brand_name() }}</h2>
        <ul class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3" role="list">
            @foreach($institutions as $institution)
                <li><a href="{{ route('institutions.show', $institution->slug) }}" class="card card-hover group flex items-center justify-between p-5"><span><span class="block font-display text-lg font-semibold">{{ $institution->name }}</span><span class="mt-1 block text-sm text-ink-muted">{{ $institution->typeLabel() }}@if($institution->city) · {{ $institution->city }}@endif</span></span><x-icon name="arrow-up-right" class="h-5 w-5 text-ink-muted transition group-hover:text-primary-700" /></a></li>
            @endforeach
        </ul>
    </div>
</section>
@endif

<section class="mk-section pt-0 sm:pt-0">
    <div class="mk-container">
        <div class="relative overflow-hidden rounded-2xl bg-ink px-8 py-12 text-white sm:px-12 sm:py-16">
            <div class="mk-pattern pointer-events-none absolute inset-0 opacity-40 [filter:invert(1)]" aria-hidden="true"></div>
            <div class="relative flex flex-col items-start justify-between gap-8 lg:flex-row lg:items-end">
                <div><h2 class="font-display text-3xl font-medium leading-tight sm:text-5xl" style="letter-spacing:-.03em">See it with your own structure.</h2>
                    <p class="mt-4 max-w-xl text-white/70">Tell us how your institution is organised. We will set up a demonstration with synthetic data shaped like yours: your faculties, your grading policy, your fees.</p></div>
                <a href="{{ route('contact') }}" class="btn btn-lg bg-white text-ink hover:bg-paper">Request a demo <x-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>
        </div>
    </div>
</section>
@endsection
