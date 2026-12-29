{{-- $photo: array{src, alt, credit, own}; $class: sizing classes --}}
<figure class="site-figure {{ $class ?? 'aspect-[4/3]' }}">
    <img src="{{ $photo['src'] }}" alt="{{ $photo['alt'] }}" loading="{{ $eager ?? false ? 'eager' : 'lazy' }}" decoding="async">
    @if($photo['credit'] ?? null)<figcaption>{{ $photo['credit'] }}</figcaption>@endif
</figure>
