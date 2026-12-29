@props(['name', 'class' => 'h-5 w-5', 'label' => null])
@php
    static $iconCache = [];
    if (! array_key_exists($name, $iconCache)) {
        $file = resource_path('svg/lucide/' . basename($name) . '.svg');
        $svg = is_file($file) ? file_get_contents($file) : '';
        $svg = preg_replace('/<!--.*?-->/s', '', $svg);
        // Keep only the inner shapes; the wrapper is rebuilt below with our attributes.
        $iconCache[$name] = trim(preg_replace('/^.*?<svg[^>]*>|<\/svg>\s*$/s', '', $svg));
    }
@endphp
<svg {{ $attributes->merge(['class' => $class]) }} xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" @if($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" focusable="false" @endif>{!! $iconCache[$name] !!}</svg>
