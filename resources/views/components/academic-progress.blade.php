@props(['value' => 0, 'label' => 'Progress', 'description' => null, 'max' => 100])
@php $percentage = $max > 0 ? min(100, max(0, ($value / $max) * 100)) : 0; @endphp

<div {{ $attributes->merge(['class' => 'space-y-2']) }}>
    <div class="flex items-end justify-between gap-4">
        <div><p class="text-sm font-semibold text-text-primary">{{ $label }}</p>@if($description)<p class="text-xs text-text-muted">{{ $description }}</p>@endif</div>
        <span class="text-sm font-bold text-text-primary">{{ is_numeric($value) ? rtrim(rtrim(number_format($value, 1), '0'), '.') : $value }}{{ $max === 100 ? '%' : '' }}</span>
    </div>
    <div class="progress-track" role="progressbar" aria-label="{{ $label }}" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-value" style="width: {{ $percentage }}%"></div></div>
</div>
