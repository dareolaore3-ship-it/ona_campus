@extends('layouts.marketing')
@section('title', 'Pricing — ' . brand_name())

@section('content')
<section class="mk-section">
    <div class="mk-container max-w-3xl">
        <p class="mk-eyebrow">Pricing</p>
        <h1 class="mk-h1 mt-3">Priced per institution, agreed with you</h1>
        <p class="mk-lead">We don't publish a price list yet. Cost depends on the number of students, whether you host it yourself or want us to host it, and how much set-up help you need.</p>
        <div class="mt-10 grid gap-4 sm:grid-cols-2">
            <article class="mk-feature">
                <h2 class="text-base font-bold">Self-hosted</h2>
                <p class="mt-2 text-sm leading-6 text-secondary-600">Runs on standard PHP 8.2+ hosting with MySQL. You keep full control of your data and your server.</p>
            </article>
            <article class="mk-feature">
                <h2 class="text-base font-bold">Hosted for you</h2>
                <p class="mt-2 text-sm leading-6 text-secondary-600">We run, update and back up the platform. Hosting location and data-processing terms are agreed in writing before any data is loaded.</p>
            </article>
        </div>
        <p class="mt-8 text-sm text-secondary-600">Every option includes all modules listed on the <a href="{{ route('features') }}" class="font-semibold text-primary-700 underline">product page</a>. No paid AI service is needed.</p>
        <a href="{{ route('contact') }}" class="btn-primary btn-lg mt-8">Ask for a quote</a>
    </div>
</section>
@endsection
