@extends('layouts.app')
@section('title', 'Message a lecturer · ' . institution_name())
@php $selected = $selectedLecturerId ? $lecturers->firstWhere('id', (int) $selectedLecturerId) : null; @endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="My children" title="Message a lecturer" subtitle="Write privately to lecturers who teach your linked children. Messages are kept on record by the institution." />

    <div class="grid gap-6 lg:grid-cols-[18rem_1fr]">
        <section class="card self-start" aria-labelledby="contacts-h">
            <div class="card-header"><h2 id="contacts-h" class="card-title">Lecturers</h2></div>
            @if($lecturers->isEmpty())
                <p class="px-5 py-4 text-sm text-ink-muted">Lecturers appear once your child is registered on their courses.</p>
            @else
                <ul class="divide-y divide-line" role="list">
                    @foreach($lecturers as $lecturer)
                        <li><a href="{{ route('parent.teacher-communication', ['lecturer_id' => $lecturer->id]) }}" class="block px-5 py-3 hover:bg-paper {{ $selected?->id === $lecturer->id ? 'bg-primary-50/60' : '' }}" @if($selected?->id === $lecturer->id) aria-current="true" @endif><span class="block truncate text-sm font-medium text-ink">{{ $lecturer->user?->name }}</span><span class="block truncate text-xs text-ink-muted">{{ $lecturer->specialization ?: ($lecturer->department?->name ?? 'Lecturer') }}</span></a></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card flex min-h-[22rem] flex-col" aria-labelledby="conv-h">
            @if($selected)
                <div class="card-header"><h2 id="conv-h" class="card-title">{{ $selected->user?->name }}</h2></div>
                <ol class="max-h-[28rem] flex-1 space-y-3 overflow-y-auto px-5 py-5" role="list">
                    @forelse($messages as $msg)
                        @php($mine = $msg->sender_id == auth()->id())
                        <li class="flex {{ $mine ? 'justify-end' : '' }}"><div class="max-w-[85%] rounded-lg px-4 py-2.5 text-sm {{ $mine ? 'bg-primary-600 text-white' : 'border border-line bg-paper text-ink' }}"><p class="whitespace-pre-line">{{ $msg->content }}</p><p class="mt-1 text-[11px] {{ $mine ? 'text-white/70' : 'text-ink-muted' }}">{{ $msg->created_at->format('j M, g:i a') }}</p></div></li>
                    @empty
                        <li class="text-sm text-ink-muted">No messages yet. Introduce yourself and say which child you are writing about.</li>
                    @endforelse
                </ol>
                <form method="POST" action="{{ route('parent.teacher-communication.send') }}" class="space-y-3 border-t border-line px-5 py-4">
                    @csrf
                    <input type="hidden" name="receiver_id" value="{{ $selected->user_id }}">
                    <label for="content" class="sr-only">Message to {{ $selected->user?->name }}</label>
                    <textarea id="content" name="content" rows="3" class="form-input" required placeholder="Write a message">{{ old('content') }}</textarea>
                    @error('content')<p class="form-error">{{ $message }}</p>@enderror
                    <button type="submit" class="btn-primary"><x-icon name="send" class="h-4 w-4" /> Send</button>
                </form>
            @else
                <div class="flex flex-1 items-center justify-center p-6"><x-empty title="Choose a lecturer" icon="mail" class="border-0">Pick someone from the list to read or start a conversation.</x-empty></div>
            @endif
        </section>
    </div>
</div>
@endsection
