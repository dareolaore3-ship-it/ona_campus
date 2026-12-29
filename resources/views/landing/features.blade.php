@extends('layouts.marketing')
@section('title', 'Product — ' . brand_name())
@section('meta_description', 'Modules for courses, attendance, results, fees, parent access, announcements, events, messaging and community.')

@section('content')
<section class="mk-section border-b border-secondary-200 bg-secondary-50">
    <div class="mk-container">
        <p class="mk-eyebrow">Product</p>
        <h1 class="mk-h1 mt-3">Everything here works today</h1>
        <p class="mk-lead">This page lists only modules that exist in the product and are covered by automated tests. Planned work is listed separately so you know exactly what you are getting.</p>
    </div>
</section>

<section class="mk-section">
    <div class="mk-container grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($features as $feature)
            <article class="mk-feature">
                <span class="mk-icon"><x-mk-icon :name="$feature['icon']" /></span>
                <h2 class="mt-4 text-base font-bold">{{ $feature['title'] }}</h2>
                <p class="mt-2 text-sm leading-6 text-secondary-600">{{ $feature['description'] }}</p>
            </article>
        @endforeach
    </div>
</section>

<section class="mk-section border-y border-secondary-200 bg-secondary-50">
    <div class="mk-container">
        <h2 class="mk-h2">Who does what</h2>
        <div class="mt-8 overflow-x-auto rounded-xl border border-secondary-200 bg-white">
            <table class="data-table">
                <thead><tr><th scope="col">Role</th><th scope="col">What they can do</th></tr></thead>
                <tbody>
                @foreach($roles as $role)
                    <tr><th scope="row" class="whitespace-nowrap px-5 py-4 text-left text-sm font-semibold text-secondary-900">{{ $role['name'] }}</th><td>{{ $role['does'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="mk-section">
    <div class="mk-container grid gap-8 lg:grid-cols-2">
        <div>
            <h2 class="mk-h2">Institution types</h2>
            <p class="mt-3 text-sm leading-7 text-secondary-600">Each institution is set up as a university, polytechnic, college of education, secondary school or primary school. Its name, description, contact details and parent-access policy are its own. Departments and courses are created by each institution, so no two have to share a structure.</p>
        </div>
        <div>
            <h2 class="mk-h2">On the roadmap</h2>
            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-7 text-secondary-600">
                <li>Term and class wording for primary and secondary schools throughout the interface</li>
                <li>Alumni profiles and directory</li>
                <li>Online fee payment through a Nigerian payment provider</li>
                <li>Faculty-level hierarchy and full workflows for department and faculty officers</li>
                <li>SMS notifications</li>
            </ul>
        </div>
    </div>
</section>
@endsection
