@props(['messages', 'for' => null])

@if ($messages)
    <ul @if($for) id="{{ $for }}-error" @endif {{ $attributes->merge(['class' => 'form-error space-y-1']) }} role="alert">
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
