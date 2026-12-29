@extends('layouts.marketing')
@section('title', 'Terms of use — ' . brand_name())

@section('content')
<section class="mk-section">
    <div class="mk-container max-w-3xl">
        <p class="mk-eyebrow">Terms of use</p>
        <h1 class="mk-h1 mt-3">Using {{ brand_name() }}</h1>
        <div class="mt-6 rounded-lg border border-accent-300 bg-accent-50 p-4 text-sm text-secondary-800" role="note">
            Standard product terms. Each institution's agreement with the operator, and the institution's own rules, take precedence and must be reviewed by a qualified lawyer before launch.
        </div>
        <div class="prose-legal">
            <h2>Accounts</h2>
            <p>Student and staff accounts are created by your institution. Parents and community members may register themselves. Keep your password private and tell your institution straight away if you think someone else has used your account.</p>
            <h2>Acceptable use</h2>
            <ul>
                <li>Use the platform only for your own studies, teaching, administration or family involvement.</li>
                <li>Do not try to access records you are not entitled to see, or share someone else's information without permission.</li>
                <li>Discussion posts must be respectful and lawful. Institutions may remove posts and suspend accounts that break their rules.</li>
            </ul>
            <h2>Records</h2>
            <p>Academic records shown in the platform are maintained by your institution. If something looks wrong, contact your institution; it is responsible for correcting it.</p>
            <h2>Availability</h2>
            <p>We aim to keep the service available but cannot guarantee it will be uninterrupted. Institutions should keep their own backups as agreed with the operator.</p>
            <h2>Privacy</h2>
            <p>See the <a href="{{ route('privacy') }}" class="text-primary-700 underline">privacy notice</a>.</p>
        </div>
    </div>
</section>
@endsection
