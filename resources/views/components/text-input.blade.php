@props(['disabled' => false])
@php
    // Mark the field invalid for assistive tech; the error list below it is announced (role="alert").
    $field = $attributes->get('name');
    $hasError = $field && isset($errors) && $errors->has(str_replace(['[', ']'], ['.', ''], $field));
@endphp
<input @disabled($disabled) @if($hasError) aria-invalid="true" @endif {{ $attributes->merge(['class' => 'form-input']) }}>
