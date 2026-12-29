@extends('layouts.app')

@section('title', 'Parent links · ' . institution_name())

@section('content')
<x-page-header eyebrow="People" title="Parent links" subtitle="Parents see a child's records only after you verify the relationship{{ $policy === 'student_consent' ? ' and the student approves the request' : '' }}. Every decision is recorded in the audit log." />

<section class="mb-8" aria-labelledby="pending-title">
    <div class="mb-3 flex items-center justify-between">
        <h2 id="pending-title" class="section-title">Waiting for verification <span class="ml-1 text-ink-muted">{{ $pending->count() }}</span></h2>
    </div>
    @if($pending->isEmpty())
        <x-empty title="No relationships to verify" icon="shield-check">New parent requests appear here.</x-empty>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Parent</th><th>Student</th><th>Relationship</th><th>Student consent</th><th>Requested</th><th class="text-right">Decision</th></tr></thead>
                <tbody>
                @foreach($pending as $link)
                    <tr>
                        <td><p class="font-medium text-ink">{{ $link->parent?->user?->name }}</p><p class="text-xs text-ink-muted">{{ $link->parent?->user?->email }}</p></td>
                        <td><p class="font-medium text-ink">{{ $link->student?->user?->name }}</p><p class="text-xs text-ink-muted">{{ $link->student?->student_id }}</p></td>
                        <td>{{ \App\Models\ParentChildLink::RELATIONSHIPS[$link->relationship] ?? 'Not stated' }}</td>
                        <td>@if($policy === 'admin_verification')<span class="text-xs text-ink-muted">Not required</span>@else<x-status-badge :status="$link->status" />@endif</td>
                        <td class="whitespace-nowrap text-xs">{{ $link->requested_at?->format('d M Y, H:i') }}</td>
                        <td>
                            <div class="flex flex-wrap justify-end gap-2" x-data="{ reject: false }">
                                <form method="POST" action="{{ route('universityadmin.parent-links.verify', $link) }}">@csrf<button class="btn-primary btn-sm" type="submit"><x-icon name="shield-check" class="h-4 w-4" /> Verify</button></form>
                                <button type="button" class="btn-secondary btn-sm" @click="reject = !reject" :aria-expanded="reject.toString()">Reject</button>
                                <form x-show="reject" x-cloak method="POST" action="{{ route('universityadmin.parent-links.reject', $link) }}" class="flex w-full gap-2 pt-2">@csrf
                                    <label class="sr-only" for="reason-{{ $link->id }}">Reason</label>
                                    <input id="reason-{{ $link->id }}" name="reason" class="form-input" required maxlength="500" placeholder="Reason shared with the parent">
                                    <button class="btn-danger btn-sm" type="submit">Send</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<div class="grid gap-6 xl:grid-cols-[1.4fr_1fr]">
    <section aria-labelledby="active-title">
        <h2 id="active-title" class="section-title mb-3">Active links</h2>
        @if($active->isEmpty())
            <x-empty title="No verified links yet" icon="heart-handshake" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Parent</th><th>Student</th><th>Verified</th><th class="text-right">Access</th></tr></thead>
                    <tbody>
                    @foreach($active as $link)
                        <tr>
                            <td class="font-medium text-ink">{{ $link->parent?->user?->name }}</td>
                            <td>{{ $link->student?->user?->name }} <span class="text-xs text-ink-muted">{{ $link->student?->student_id }}</span></td>
                            <td class="text-xs">{{ $link->verified_at?->format('d M Y') }}@if($link->verifier) · {{ $link->verifier->name }}@endif</td>
                            <td class="text-right" x-data="{ open: false }">
                                <button type="button" class="btn-ghost btn-sm" @click="open = !open">End access</button>
                                <form x-show="open" x-cloak method="POST" action="{{ route('universityadmin.parent-links.revoke', $link) }}" class="mt-2 flex gap-2">@csrf
                                    <label class="sr-only" for="revoke-{{ $link->id }}">Reason</label>
                                    <input id="revoke-{{ $link->id }}" name="reason" class="form-input" required maxlength="500" placeholder="Reason (kept in the audit log)">
                                    <button class="btn-danger btn-sm" type="submit">Confirm</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card" aria-labelledby="connect-title">
        <div class="card-header"><h2 id="connect-title" class="card-title">Link accounts directly</h2></div>
        <div class="card-body space-y-5">
            <p class="text-sm text-ink-muted">Use this when the relationship was confirmed in person (for example at registration). Linking here counts as verification.</p>
            <form method="GET" class="grid gap-3 sm:grid-cols-2">
                <div><label class="form-label" for="parent_search">Find parent</label><input id="parent_search" name="parent_search" value="{{ $parentSearch }}" class="form-input" placeholder="Name, email or ID"></div>
                <div><label class="form-label" for="student_search">Find student</label><input id="student_search" name="student_search" value="{{ $studentSearch }}" class="form-input" placeholder="Name, email or ID"></div>
                <div class="sm:col-span-2"><button class="btn-secondary btn-sm" type="submit"><x-icon name="search" class="h-4 w-4" /> Search</button></div>
            </form>
            <form method="POST" action="{{ route('universityadmin.parent-connections.store') }}" class="space-y-4">
                @csrf
                <div><label class="form-label" for="parent_id">Parent</label><select id="parent_id" name="parent_id" class="form-input" required><option value="">Select a parent</option>@foreach($parents as $parent)<option value="{{ $parent->id }}" @selected(old('parent_id') == $parent->id)>{{ $parent->user->name }} — {{ $parent->user->email }}</option>@endforeach</select></div>
                <div><label class="form-label" for="student_id">Student</label><select id="student_id" name="student_id" class="form-input" required><option value="">Select a student</option>@foreach($students as $student)<option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->user->name }} — {{ $student->student_id }}</option>@endforeach</select></div>
                <button class="btn-primary w-full" type="submit"><x-icon name="link" class="h-4 w-4" /> Link and verify</button>
            </form>
        </div>
    </section>
</div>
@endsection
