@props(['name' => 'book'])
{{-- Legacy alias: maps older icon names onto the single Lucide icon set. --}}
@php($map = ['book' => 'book-open', 'check' => 'clipboard-check', 'chart' => 'chart-column', 'wallet' => 'wallet', 'shield' => 'shield-check', 'megaphone' => 'megaphone', 'chat' => 'message-square', 'mail' => 'mail', 'spark' => 'zap', 'building' => 'building-2', 'signal' => 'wifi', 'lock' => 'lock'])
<x-icon :name="$map[$name] ?? 'book-open'" {{ $attributes->merge(['class' => 'h-5 w-5']) }} />
