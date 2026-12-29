@extends('layouts.marketing')
@section('title', 'Privacy notice — ' . brand_name())

@section('content')
<section class="mk-section">
    <div class="mk-container max-w-3xl">
        <p class="mk-eyebrow">Privacy notice</p>
        <h1 class="mk-h1 mt-3">How personal data is handled</h1>
        <div class="mt-6 rounded-lg border border-accent-300 bg-accent-50 p-4 text-sm text-secondary-800" role="note">
            This is the product's standard notice. Each institution that uses {{ brand_name() }} must review it with its Data Protection Officer and publish its own details (controller name, contact, retention periods and lawful bases) before going live.
        </div>
        <div class="prose-legal">
            <h2>Who is responsible</h2>
            <p>Your institution decides why and how your academic and personal records are used, so it is the <strong>data controller</strong> under the Nigeria Data Protection Act 2023 (NDPA). Whoever operates the {{ brand_name() }} installation for the institution acts as a <strong>data processor</strong> on its instructions.</p>
            <h2>What we hold</h2>
            <ul>
                <li>Account details: name, email, phone number, role and institution.</li>
                <li>For students: student ID, department, course registrations, attendance, results the institution has published, fees and payments.</li>
                <li>For parents and guardians: contact details and the links students have approved.</li>
                <li>Messages, discussion posts and notifications you create or receive.</li>
                <li>Security records: sign-in activity and an audit log of sensitive actions, including IP address and browser type.</li>
            </ul>
            <h2>Why it is used</h2>
            <p>To run your institution's academic services (performance of a contract or a public task, depending on the institution), to keep the service secure (legitimate interests), and — for parent access — on the basis of the student's consent, which can be withdrawn at any time from the student's “Parent access” page.</p>
            <h2>Who can see it</h2>
            <p>Only people at your own institution whose role requires it, and parents a student has approved. Records are separated by institution; one institution cannot see another's data. The platform does not sell data, show advertising, or send your data to AI services.</p>
            <h2>Your rights</h2>
            <p>Under the NDPA you can ask to access, correct or delete your data, object to processing, withdraw consent and ask for a copy in a portable format. Signed-in users can download a copy of their data from their profile page. For anything else, contact your institution. Some academic records may have to be kept for a period the institution is required to observe, even if you ask for deletion.</p>
            <h2>Security</h2>
            <p>Access is checked on the server for every request; passwords are stored as one-way hashes; sign-in attempts are rate-limited; and sensitive administrative actions are logged.</p>
            <h2>Complaints</h2>
            <p>Contact your institution first. You may also complain to the Nigeria Data Protection Commission (NDPC).</p>
            <h2>Contact</h2>
            <p>About this installation: @if(config('brand.support_email'))<a class="text-primary-700 underline" href="mailto:{{ config('brand.support_email') }}">{{ config('brand.support_email') }}</a>@else use the <a class="text-primary-700 underline" href="{{ route('contact') }}">contact form</a>@endif.</p>
        </div>
    </div>
</section>
@endsection
