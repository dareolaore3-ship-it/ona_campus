<section class="card p-6" aria-labelledby="my-data-heading">
    <h2 id="my-data-heading" class="text-base font-bold text-secondary-900">Your data</h2>
    <p class="mt-1 text-sm leading-6 text-secondary-600">Download a copy of the personal information {{ brand_name() }} holds about you (JSON file). To correct or delete institutional records, contact your institution. See the <a href="{{ route('privacy') }}" class="font-semibold text-primary-700 underline">privacy notice</a>.</p>
    <a href="{{ route('profile.export') }}" class="btn-secondary btn-sm mt-4">Download my data</a>
</section>
