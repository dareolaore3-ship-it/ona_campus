@extends('layouts.app')
@section('title', $ticket->reference . ' · support')
@section('content')
<x-page-header eyebrow="{{ $ticket->reference }} · {{ \App\Models\SupportTicket::CATEGORIES[$ticket->category] ?? $ticket->category }}" title="{{ $ticket->subject }}" subtitle="From {{ $ticket->user?->name }}{{ $ticket->student ? ', about ' . $ticket->student->user?->name : '' }} · opened {{ $ticket->created_at->format('j M Y, H:i') }}">
    <a href="{{ route('support.index') }}" class="btn-ghost"><x-icon name="arrow-left" class="h-4 w-4" /> All enquiries</a>
    @if($ticket->status !== 'closed')<form method="POST" action="{{ route('support.close', $ticket) }}">@csrf<button class="btn-secondary" type="submit"><x-icon name="circle-check" class="h-4 w-4" /> Close</button></form>@endif
</x-page-header>
<ol class="max-w-3xl space-y-4" role="list">
    @foreach($ticket->messages as $m)
        <li class="card p-5 {{ $m->from_staff ? 'border-primary-200 bg-primary-50/40' : '' }}">
            <p class="text-xs font-semibold {{ $m->from_staff ? 'text-primary-700' : 'text-ink-muted' }}">{{ $m->user?->name }}{{ $m->from_staff ? ' · ' . institution_name() : '' }} · {{ $m->created_at->format('j M Y, H:i') }}</p>
            <p class="mt-2 whitespace-pre-line text-sm text-ink">{{ $m->body }}</p>
        </li>
    @endforeach
</ol>
@if($ticket->status !== 'closed')
    <form method="POST" action="{{ route('support.reply', $ticket) }}" class="card mt-6 max-w-3xl p-5">@csrf
        <label class="form-label" for="reply">Reply</label>
        <textarea id="reply" name="body" rows="4" class="form-input" required maxlength="5000"></textarea>
        <div class="mt-3 flex justify-end"><button class="btn-primary" type="submit"><x-icon name="send" class="h-4 w-4" /> Send reply</button></div>
    </form>
@else
    <p class="mt-6 text-sm text-ink-muted">This enquiry is closed. Start a new one if you need more help.</p>
@endif
@endsection
