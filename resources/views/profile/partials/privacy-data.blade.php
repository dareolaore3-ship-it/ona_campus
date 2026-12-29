<section class="grid gap-6 p-5 sm:p-6 md:grid-cols-[14rem_1fr]" aria-labelledby="my-data-heading">
    <div><h2 id="my-data-heading" class="card-title">Your data</h2><p class="mt-1 text-sm text-ink-muted">See the <a href="{{ route('privacy') }}" class="link">privacy notice</a>.</p></div>
    <div>
        <p class="text-sm leading-6 text-ink-soft">Download a copy of the personal information {{ brand_name() }} holds about you as a JSON file. To correct institutional records such as results or fees, contact your institution.</p>
        <a href="{{ route('profile.export') }}" class="btn-secondary mt-4"><x-icon name="download" class="h-4 w-4" /> Download my data</a>
    </div>
</section>
