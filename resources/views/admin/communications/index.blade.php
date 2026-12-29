@extends('layouts.app')
@section('title', 'Parent contacts · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Communication" title="Parent contacts" subtitle="Parents and guardians with an approved link to at least one student. To reach them all at once, post an announcement for Parents.">
        <a href="{{ route('universityadmin.announcements') }}#new-announcement" class="btn-primary"><x-icon name="megaphone" class="h-4 w-4" /> Message all parents</a>
        <a href="{{ route('universityadmin.parent-connections') }}" class="btn-secondary">Link requests</a>
    </x-page-header>

    @if($parents->isEmpty())
        <x-empty title="No connected parents yet" icon="users">Parents appear here once a link request to a student has been approved.</x-empty>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Connected parents</caption>
                <thead><tr><th scope="col">Parent or guardian</th><th scope="col">Relationship</th><th scope="col">Children</th><th scope="col">Phone</th></tr></thead>
                <tbody>
                    @foreach($parents as $parent)
                        <tr>
                            <td><span class="font-medium text-ink">{{ $parent->user?->name }}</span>@if($parent->user?->email)<a href="mailto:{{ $parent->user->email }}" class="block text-xs text-ink-muted hover:underline">{{ $parent->user->email }}</a>@endif</td>
                            <td class="capitalize">{{ $parent->relationship ?: '—' }}</td>
                            <td><div class="flex flex-wrap gap-1">@forelse($parent->students as $child)<span class="chip">{{ $child->user?->name }}</span>@empty<span class="text-ink-muted">—</span>@endforelse</div></td>
                            <td class="whitespace-nowrap">@if($parent->user?->phone)<a href="tel:{{ $parent->user->phone }}" class="hover:underline">{{ $parent->user->phone }}</a>@else<span class="text-ink-muted">Not given</span>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $parents->links() }}
    @endif
</div>
@endsection
