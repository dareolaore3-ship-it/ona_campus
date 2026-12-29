@extends('layouts.app')
@section('title', 'Help & support · ' . institution_name())
@section('content')
<x-page-header eyebrow="{{ $desk ? 'Support desk' : 'Help & support' }}" title="{{ $desk ? 'Enquiries' : 'Ask the institution' }}" subtitle="{{ $desk ? 'Questions from students, parents and staff. Replying notifies the requester.' : 'Send a question to the right office and follow the replies here.' }}" />
<div class="grid gap-6 {{ $desk ? '' : 'xl:grid-cols-[1fr_24rem]' }}">
    <div>
        <div class="tabs mb-4">
            @foreach([null => 'All', 'open' => 'Open', 'answered' => 'Answered', 'closed' => 'Closed'] as $k => $label)
                <a href="{{ route('support.index', array_filter(['status' => $k])) }}" class="tab {{ $status == $k ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
        @if($tickets->isEmpty())
            <x-empty title="No enquiries" icon="life-buoy" />
        @else
            <ul class="card divide-y divide-line" role="list">@foreach($tickets as $t)
                <li><a href="{{ route('support.show', $t) }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 hover:bg-paper">
                    <div class="min-w-0"><p class="font-medium text-ink">{{ $t->subject }}</p><p class="text-xs text-ink-muted">{{ $t->reference }} · {{ \App\Models\SupportTicket::CATEGORIES[$t->category] ?? $t->category }}@if($desk) · {{ $t->user?->name }}@endif @if($t->student) · about {{ $t->student->user?->name }}@endif</p></div>
                    <div class="flex items-center gap-3"><span class="text-xs text-ink-muted">{{ $t->updated_at->diffForHumans() }}</span><x-status-badge :status="$t->status" /></div>
                </a></li>
            @endforeach</ul>
            <div class="mt-4">{{ $tickets->links() }}</div>
        @endif
    </div>
    @unless($desk)
        <form method="POST" action="{{ route('support.store') }}" class="card h-fit">@csrf
            <div class="card-header"><h2 class="card-title">New enquiry</h2></div>
            <div class="card-body space-y-3">
                <div><label class="form-label" for="s-cat">Topic</label><select id="s-cat" name="category" class="form-input">@foreach(\App\Models\SupportTicket::CATEGORIES as $k => $v)<option value="{{ $k }}" @selected(old('category') === $k)>{{ $v }}</option>@endforeach</select></div>
                @if($children->isNotEmpty())
                    <div><label class="form-label" for="s-child">About</label><select id="s-child" name="student_id" class="form-input"><option value="">General question</option>@foreach($children as $c)<option value="{{ $c->id }}">{{ $c->user?->name }}</option>@endforeach</select>@error('student_id')<p class="form-error">{{ $message }}</p>@enderror</div>
                @endif
                <div><label class="form-label" for="s-sub">Subject</label><input id="s-sub" name="subject" class="form-input" required maxlength="200" value="{{ old('subject') }}"></div>
                <div><label class="form-label" for="s-body">Message</label><textarea id="s-body" name="body" rows="5" class="form-input" required maxlength="5000">{{ old('body') }}</textarea><p class="form-help">Do not include passwords or card details.</p></div>
                <button class="btn-primary w-full" type="submit"><x-icon name="send" class="h-4 w-4" /> Send</button>
            </div>
        </form>
    @endunless
</div>
@endsection
