@extends('layouts.app')
@section('title', 'Connect a child · ' . institution_name())
@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <x-page-header eyebrow="My children" title="Connect a child" :subtitle="'Enter the student number issued by ' . institution_name() . '. Your child approves the request from their own account before you see anything.'" />

    <form method="POST" action="{{ route('parent.connect-child.store') }}" class="fieldset flex flex-col gap-3 sm:flex-row sm:items-end">
        @csrf
        <div class="flex-1"><label class="form-label" for="student_id">Student number</label><input id="student_id" name="student_id" value="{{ old('student_id') }}" class="form-input font-mono" placeholder="e.g. DEMO-2026-000001" required autocomplete="off" @error('student_id') aria-invalid="true" aria-describedby="sid-err" @enderror>@error('student_id')<p id="sid-err" class="form-error">{{ $message }}</p>@enderror</div>
        <button class="btn-primary" type="submit">Send request</button>
    </form>

    <section aria-labelledby="links-h">
        <h2 id="links-h" class="section-title mb-3">Your children and requests</h2>
        @if($links->isEmpty())
            <x-empty title="No requests yet" icon="users">Connect your child to view their results, attendance and fees.</x-empty>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th scope="col">Student</th><th scope="col">Student number</th><th scope="col">Requested</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Action</span></th></tr></thead>
                    <tbody>
                        @foreach($links as $link)
                            <tr>
                                <td class="font-medium text-ink">{{ $link->student?->user?->name }}</td>
                                <td class="font-mono text-xs">{{ $link->student?->student_id }}</td>
                                <td class="whitespace-nowrap">{{ $link->requested_at?->format('j M Y') ?? '—' }}</td>
                                <td><x-status-badge :status="$link->status" /></td>
                                <td class="text-right">
                                    @if($link->status === 'pending')<form method="POST" action="{{ route('parent.connect-child.cancel', $link) }}">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-danger-700" type="submit">Cancel request</button></form>
                                    @elseif($link->status === 'approved')<a class="btn-secondary btn-sm" href="{{ route('parent.children.performance', $link->student) }}">View child</a>
                                    @else<span class="text-xs text-ink-muted">No access</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
