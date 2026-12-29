@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'alert-success']) }} role="status">
        <x-icon name="circle-check" class="mt-0.5 h-4 w-4 shrink-0" />
        <span>{{ $status }}</span>
    </div>
@endif
