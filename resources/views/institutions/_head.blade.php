<section class="site-page-head">
    <div class="mk-container grid gap-10 py-14 sm:py-20 {{ isset($photo) ? 'lg:grid-cols-[1.1fr_.9fr] lg:items-center' : '' }}">
        <div class="motion-stagger">
            <p class="mk-eyebrow">{{ $eyebrow ?? $institution->name }}</p>
            <h1 class="site-page-title">{{ $title }}</h1>
            @if($lead ?? null)<p class="mk-lead">{{ $lead }}</p>@endif
            @isset($actions)<div class="mt-8 flex flex-wrap gap-3">{!! $actions !!}</div>@endisset
        </div>
        @isset($photo)@include('institutions._figure', ['photo' => $photo, 'class' => 'aspect-[16/10] hidden lg:block', 'eager' => true])@endisset
    </div>
</section>
