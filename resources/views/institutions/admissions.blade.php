@extends('layouts.marketing')
@section('title', 'Admissions · ' . $institution->name)
@include('institutions._chrome')
@section('content')
@include('institutions._head', ['eyebrow' => 'Admissions', 'title' => $admissionsOpen ? 'Applications are open' : 'Admissions information', 'lead' => $admissionsOpen ? $open->count() . ' ' . \Illuminate\Support\Str::plural('programme', $open->count()) . ' accept online applications. Apply in one sitting, upload your documents and follow every decision online.' : 'Online applications are closed at the moment. You can still read about our programmes and send the admissions office a question.', 'photo' => $photo, 'actions' => ($admissionsOpen ? '<a href="' . e(route('institutions.apply', $institution->slug)) . '" class="btn-primary btn-lg">Start an application</a>' : '') . '<a href="' . e(route('admissions.track')) . '" class="btn-secondary btn-lg">Track an application</a>'])

<section class="mk-section">
    <div class="mk-container grid gap-14 lg:grid-cols-[1.2fr_.8fr]">
        <div>
            <h2 class="mk-h2">How admission works</h2>
            <ol class="mt-10 space-y-8" role="list">
                @foreach([
                    ['Choose a programme', 'Check the entry requirements on the programme and make sure your documents are ready as PDF or image files.'],
                    ['Apply online', 'Fill in the application form, upload your documents and give your consent to processing under the Nigeria Data Protection Act.'],
                    ['Keep your reference', 'You receive an application number by email. Use it with your email address to track the decision at any time.'],
                    ['Decision and offer', 'The admissions office reviews your application. If you are admitted, your offer letter is available to download and you are enrolled with a student number.'],
                ] as $i => [$step, $text])
                    <li class="flex gap-6"><span class="mk-index w-8 shrink-0 pt-1">{{ sprintf('%02d', $i + 1) }}</span><div class="border-t border-line pt-4"><h3 class="font-display text-xl font-semibold text-ink">{{ $step }}</h3><p class="mt-2 leading-7 text-ink-soft">{{ $text }}</p></div></li>
                @endforeach
            </ol>
        </div>
        <aside class="space-y-10">
            <section aria-labelledby="open-h">
                <h2 id="open-h" class="font-display text-xl font-semibold text-ink">Programmes admitting now</h2>
                @if($admissionsOpen && $open->isNotEmpty())
                    <ul class="mt-4 divide-y divide-line border-y border-line" role="list">
                        @foreach($open as $p)<li class="flex items-center justify-between gap-4 py-3"><span><span class="font-medium text-ink">{{ $p->name }}</span><span class="block text-xs text-ink-muted">{{ collect([$p->award, $p->department?->name])->filter()->join(' · ') }}</span></span><a class="link shrink-0 text-sm" href="{{ route('institutions.apply', [$institution->slug, 'programme' => $p->id]) }}">Apply<span class="sr-only"> to {{ $p->name }}</span></a></li>@endforeach
                    </ul>
                @else
                    <p class="mt-3 text-sm text-ink-muted">No programme is accepting online applications right now.</p>
                @endif
                <a href="{{ route('institutions.programmes', $institution->slug) }}" class="link mt-4 inline-flex text-sm">All {{ $programmeCount }} programmes</a>
            </section>
            <section aria-labelledby="dates-h">
                <h2 id="dates-h" class="font-display text-xl font-semibold text-ink">Key dates</h2>
                @if($dates->isNotEmpty())
                    <ul class="mt-4 space-y-3" role="list">@foreach($dates as $d)<li class="flex items-baseline justify-between gap-4 border-b border-line pb-3 text-sm"><span class="font-medium text-ink">{{ $d->title }}</span><time class="shrink-0 tabular-nums text-ink-muted" datetime="{{ $d->starts_on->toDateString() }}">{{ $d->starts_on->format('j M Y') }}</time></li>@endforeach</ul>
                @else
                    <p class="mt-3 text-sm text-ink-muted">Dates will be published with the academic calendar.</p>
                @endif
            </section>
            <section class="notice-card"><h2 class="font-semibold text-ink">Have a question?</h2><p class="mt-1 text-sm text-ink-muted">The admissions office answers enquiries by email.</p><a href="{{ route('institutions.contact', $institution->slug) }}" class="link mt-3 inline-flex text-sm">Send an enquiry</a></section>
        </aside>
    </div>
</section>
@endsection
