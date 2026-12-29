@extends('layouts.marketing')
@section('title', 'About — ' . brand_name())

@section('content')
<section class="mk-section">
    <div class="mk-container max-w-3xl">
        <p class="mk-eyebrow">About</p>
        <h1 class="mk-h1 mt-3">Why {{ brand_name() }}</h1>
        <div class="prose-legal mt-6">
            <p>“Ọ̀nà” means path in Yoruba. {{ brand_name() }} began as a university management system built and tested in a Nigerian university setting, and has been rebuilt as a product any institution can use.</p>
            <p>Most institutions we know juggle spreadsheets, paper registers, WhatsApp groups and separate portals. Parents chase results by phone. Students have little say over who sees their records. We think one well-built platform can fix most of that without expensive infrastructure.</p>
            <h2>What we care about</h2>
            <ul>
                <li><strong>Honest software.</strong> If a feature is listed, it works. If it isn't ready, we say so.</li>
                <li><strong>Privacy and consent.</strong> Students decide which parents see their records; institutions decide their policy.</li>
                <li><strong>Real-world conditions.</strong> Pages that load on slow connections and affordable phones, and hosting that fits a modest budget.</li>
                <li><strong>Separation between institutions.</strong> One institution's data is never visible to another.</li>
            </ul>
            <p>Want to talk? <a href="{{ route('contact') }}" class="font-semibold text-primary-700 underline">Get in touch</a>.</p>
        </div>
    </div>
</section>
@endsection
