@extends('layouts.marketing')
@section('title', 'Contact · ' . $institution->name)
@include('institutions._chrome')
@section('content')
@include('institutions._head', ['eyebrow' => 'Contact', 'title' => 'Contact ' . ($institution->code ?: 'us'), 'lead' => 'Questions about admissions, fees, transcripts or visits go to the enquiries desk and are answered by email.'])
<section class="mk-section pt-12"><div class="mk-container grid gap-12 lg:grid-cols-[.8fr_1.2fr]">
    <dl class="space-y-6 text-sm">
        @if($institution->address)<div class="flex gap-3"><x-icon name="map-pin" class="h-5 w-5 shrink-0 text-primary-700" /><div><dt class="font-semibold text-ink">Address</dt><dd class="mt-1 text-ink-soft">{{ collect([$institution->address, $institution->city, $institution->state])->filter()->join(', ') }}</dd></div></div>@endif
        @if($institution->phone)<div class="flex gap-3"><x-icon name="phone" class="h-5 w-5 shrink-0 text-primary-700" /><div><dt class="font-semibold text-ink">Phone</dt><dd class="mt-1"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $institution->phone) }}" class="link">{{ $institution->phone }}</a></dd></div></div>@endif
        @if($institution->email)<div class="flex gap-3"><x-icon name="mail" class="h-5 w-5 shrink-0 text-primary-700" /><div><dt class="font-semibold text-ink">Email</dt><dd class="mt-1"><a href="mailto:{{ $institution->email }}" class="link">{{ $institution->email }}</a></dd></div></div>@endif
        @if($institution->website)<div class="flex gap-3"><x-icon name="globe" class="h-5 w-5 shrink-0 text-primary-700" /><div><dt class="font-semibold text-ink">Website</dt><dd class="mt-1"><a href="{{ $institution->website }}" class="link" rel="noopener nofollow" target="_blank">Official website</a></dd></div></div>@endif
        <div class="flex gap-3"><x-icon name="file-search" class="h-5 w-5 shrink-0 text-primary-700" /><div><dt class="font-semibold text-ink">Applicants</dt><dd class="mt-1"><a href="{{ route('admissions.track') }}" class="link">Track an application</a></dd></div></div>
    </dl>
    @include('institutions._enquiry-form')
</div></section>
@endsection
