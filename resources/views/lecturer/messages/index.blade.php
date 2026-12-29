@extends('layouts.app')
@section('title', 'Messages · ' . institution_name())
@php $me = auth()->id(); @endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Teaching" title="Messages" subtitle="Private messages with students on your courses and their parents or guardians." />

    <div class="grid gap-6 lg:grid-cols-[20rem_1fr]">
        <section class="card self-start" aria-labelledby="conv-h">
            <div class="card-header"><h2 id="conv-h" class="card-title">Conversations</h2></div>
            @if($conversations->isEmpty())
                <p class="px-5 py-4 text-sm text-ink-muted">No messages yet. Start one on the right.</p>
            @else
                <ul class="divide-y divide-line" role="list">
                    @foreach($conversations as $partnerId => $message)
                        @php($other = $message->sender_id === $me ? $message->receiver : $message->sender)
                        <li><a href="{{ route('lecturer.messages', ['with' => $partnerId]) }}" class="block px-5 py-3.5 hover:bg-paper {{ $partner?->id === $partnerId ? 'bg-primary-50/60' : '' }} {{ ! $message->is_read && $message->receiver_id === $me ? 'font-semibold' : '' }}" @if($partner?->id === $partnerId) aria-current="true" @endif>
                            <span class="flex items-baseline justify-between gap-2"><span class="truncate text-sm text-ink">{{ $other?->name ?? 'Deleted user' }}</span><span class="shrink-0 text-xs font-normal text-ink-muted">{{ $message->getTimeAgo() }}</span></span>
                            <span class="mt-0.5 block truncate text-sm font-normal text-ink-muted">@if($message->sender_id === $me)You: @endif{{ $message->content }}</span>
                        </a></li>
                    @endforeach
                </ul>
                @if($messages->hasPages())<div class="border-t border-line px-5 py-3">{{ $messages->links() }}</div>@endif
            @endif
        </section>

        <section class="card" aria-labelledby="thread-h">
            @if($partner)
                <div class="card-header"><h2 id="thread-h" class="card-title">{{ $partner->name }}</h2><a href="{{ route('lecturer.messages') }}" class="btn-ghost btn-sm">New message</a></div>
                <ol class="max-h-[28rem] space-y-3 overflow-y-auto px-5 py-5" role="list">
                    @forelse($thread as $m)
                        <li class="flex {{ $m->sender_id === $me ? 'justify-end' : '' }}">
                            <div class="max-w-[85%] rounded-lg px-4 py-2.5 text-sm {{ $m->sender_id === $me ? 'bg-primary-600 text-white' : 'border border-line bg-paper text-ink' }}">
                                @if($m->subject)<p class="mb-0.5 text-xs font-semibold {{ $m->sender_id === $me ? 'text-white/80' : 'text-ink-muted' }}">{{ $m->subject }}</p>@endif
                                <p class="whitespace-pre-line">{{ $m->content }}</p>
                                <p class="mt-1 text-[11px] {{ $m->sender_id === $me ? 'text-white/70' : 'text-ink-muted' }}">{{ $m->created_at->format('j M, g:i a') }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-ink-muted">No messages with {{ $partner->name }} yet.</li>
                    @endforelse
                </ol>
                <form method="POST" action="{{ route('lecturer.messages.send') }}" class="space-y-3 border-t border-line px-5 py-4">
                    @csrf
                    <input type="hidden" name="receiver_id" value="{{ $partner->id }}">
                    <label for="content" class="sr-only">Reply to {{ $partner->name }}</label>
                    <textarea id="content" name="content" rows="3" class="form-input" required placeholder="Write a reply">{{ old('content') }}</textarea>
                    @error('content')<p class="form-error">{{ $message }}</p>@enderror
                    <button type="submit" class="btn-primary"><x-icon name="send" class="h-4 w-4" /> Send</button>
                </form>
            @else
                <div class="card-header"><h2 id="thread-h" class="card-title">New message</h2></div>
                @if($contacts->isEmpty())
                    <div class="card-body"><x-empty title="No one to message yet" icon="mail">Students appear here once they are registered on a course you teach, and parents once their link is approved.</x-empty></div>
                @else
                    <form method="POST" action="{{ route('lecturer.messages.send') }}" class="card-body space-y-4">
                        @csrf
                        <div><label for="receiver_id" class="form-label">To</label><select id="receiver_id" name="receiver_id" class="form-input" required><option value="">Choose a student or parent…</option>@foreach($contacts as $c)<option value="{{ $c['id'] }}" @selected(old('receiver_id') == $c['id'])>{{ $c['label'] }}</option>@endforeach</select>@error('receiver_id')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div><label for="subject" class="form-label">Subject <span class="font-normal text-ink-muted">(optional)</span></label><input id="subject" name="subject" value="{{ old('subject') }}" class="form-input" maxlength="255"></div>
                        <div><label for="content" class="form-label">Message</label><textarea id="content" name="content" rows="5" class="form-input" required>{{ old('content') }}</textarea>@error('content')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <button type="submit" class="btn-primary"><x-icon name="send" class="h-4 w-4" /> Send message</button>
                    </form>
                @endif
            @endif
        </section>
    </div>
</div>
@endsection
