@extends('layouts.marketing')
@section('title', brand_name() . ' — Campus platform for universities, polytechnics and schools')
@section('meta_description', 'Ona Campus brings courses, attendance, results, fees, parent access and community into one secure platform for each institution.')

@section('content')
<section class="border-b border-secondary-200 bg-secondary-50">
    <div class="mk-container grid gap-12 py-14 sm:py-20 lg:grid-cols-[1.1fr_.9fr] lg:items-center">
        <div>
            <p class="mk-eyebrow">For universities, polytechnics, colleges and schools</p>
            <h1 class="mk-h1 mt-4">Run academic life in one place — and keep every family in the loop, with consent.</h1>
            <p class="mk-lead">{{ brand_name() }} gives each institution its own secure workspace for courses, attendance, results, fees, announcements and community, with parent access that students control.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('contact') }}" class="btn-primary btn-lg">Request a demo</a>
                <a href="{{ route('features') }}" class="btn-secondary btn-lg">See what it does</a>
            </div>
            <p class="mt-6 text-sm text-secondary-500">Already have an account from your institution? <a href="{{ route('login') }}" class="font-semibold text-primary-700 underline">Sign in</a></p>
        </div>

        <figure class="rounded-xl border border-secondary-200 bg-white p-6" aria-labelledby="consent-caption">
            <figcaption id="consent-caption" class="text-sm font-bold text-secondary-900">How parent access works</figcaption>
            <ol class="mt-5 space-y-5">
                <li class="flex gap-4"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary-700 text-sm font-bold text-white">1</span><div><p class="text-sm font-semibold">A parent requests access</p><p class="mt-1 text-sm text-secondary-600">using the student ID issued by the institution.</p></div></li>
                <li class="flex gap-4"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary-700 text-sm font-bold text-white">2</span><div><p class="text-sm font-semibold">The student decides</p><p class="mt-1 text-sm text-secondary-600">approve or reject. Nothing is visible before approval.</p></div></li>
                <li class="flex gap-4"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary-700 text-sm font-bold text-white">3</span><div><p class="text-sm font-semibold">The parent follows progress</p><p class="mt-1 text-sm text-secondary-600">published results, attendance and fees only.</p></div></li>
                <li class="flex gap-4"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-accent-400 text-sm font-bold text-secondary-900">4</span><div><p class="text-sm font-semibold">Consent can be withdrawn</p><p class="mt-1 text-sm text-secondary-600">at any time; access ends immediately.</p></div></li>
            </ol>
        </figure>
    </div>
</section>

<section class="mk-section">
    <div class="mk-container">
        <div class="max-w-2xl">
            <p class="mk-eyebrow">What's included</p>
            <h2 class="mk-h2 mt-3">The day-to-day work of an institution, without spreadsheets</h2>
        </div>
        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($features as $feature)
                <article class="mk-feature">
                    <span class="mk-icon"><x-mk-icon :name="$feature['icon']" /></span>
                    <h3 class="mt-4 text-base font-bold">{{ $feature['title'] }}</h3>
                    <p class="mt-2 text-sm leading-6 text-secondary-600">{{ $feature['description'] }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="mk-section border-y border-secondary-200 bg-secondary-50">
    <div class="mk-container grid gap-10 lg:grid-cols-3">
        <div>
            <span class="mk-icon"><x-mk-icon name="building" /></span>
            <h2 class="mt-4 text-lg font-bold">One platform, separate institutions</h2>
            <p class="mt-2 text-sm leading-6 text-secondary-600">Every record belongs to one institution. Staff, students and parents only ever see their own institution's data, and each institution sets its own name, structure and parent-access policy.</p>
        </div>
        <div>
            <span class="mk-icon"><x-mk-icon name="lock" /></span>
            <h2 class="mt-4 text-lg font-bold">Privacy by design</h2>
            <p class="mt-2 text-sm leading-6 text-secondary-600">Role-based access checked on the server, audit logs for sensitive actions, a downloadable copy of personal data for every user, and settings that support obligations under Nigeria's Data Protection Act 2023.</p>
        </div>
        <div>
            <span class="mk-icon"><x-mk-icon name="signal" /></span>
            <h2 class="mt-4 text-lg font-bold">Light enough for real networks</h2>
            <p class="mt-2 text-sm leading-6 text-secondary-600">No web-font downloads, no heavy scripts, layouts built for small Android screens, and amounts shown in naira. It runs on ordinary PHP hosting with MySQL.</p>
        </div>
    </div>
</section>

@if($institutions->isNotEmpty())
<section class="mk-section">
    <div class="mk-container">
        <p class="mk-eyebrow">Institution pages</p>
        <h2 class="mk-h2 mt-3">Institutions with a public page on {{ brand_name() }}</h2>
        <ul class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($institutions as $institution)
                <li><a href="{{ route('institutions.show', $institution->slug) }}" class="block rounded-xl border border-secondary-200 p-4 hover:border-primary-300 hover:bg-primary-50"><span class="block font-semibold">{{ $institution->name }}</span><span class="mt-1 block text-sm text-secondary-500">{{ $institution->typeLabel() }}@if($institution->city) · {{ $institution->city }}@endif</span></a></li>
            @endforeach
        </ul>
    </div>
</section>
@endif

<section class="mk-section">
    <div class="mk-container">
        <div class="flex flex-col items-start justify-between gap-6 rounded-2xl bg-primary-800 p-8 text-white sm:p-10 lg:flex-row lg:items-center">
            <div>
                <h2 class="text-2xl font-bold">See it with your own structure</h2>
                <p class="mt-2 max-w-xl text-primary-100">Tell us about your institution and we'll set up a demonstration with synthetic data shaped like yours.</p>
            </div>
            <a href="{{ route('contact') }}" class="btn btn-lg bg-white text-primary-800 hover:bg-primary-50">Request a demo</a>
        </div>
    </div>
</section>
@endsection
