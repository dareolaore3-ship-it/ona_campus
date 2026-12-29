@extends('layouts.app')
@section('title', 'My library loans · ' . institution_name())
@section('content')
<x-page-header eyebrow="Library" title="My loans" subtitle="Books you have borrowed. Overdue books are fined {{ number_format((float) $institution->setting('library_fine_per_day'), 2) }} {{ $institution->setting('currency') }} per day.">
    <a href="{{ route('library.catalogue') }}" class="btn-secondary"><x-icon name="search" class="h-4 w-4" /> Search the catalogue</a>
</x-page-header>
@if($loans->isEmpty())
    <x-empty title="You have no library loans" icon="book-open" />
@else
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Title</th><th>Borrowed</th><th>Due</th><th>Status</th><th class="num">Fine</th></tr></thead>
        <tbody>@foreach($loans as $loan)
            <tr>
                <td class="font-medium text-ink">{{ $loan->book?->title }}<span class="block text-xs font-normal text-ink-muted">{{ $loan->book?->author }}</span></td>
                <td>{{ $loan->issued_on->format('j M Y') }}</td>
                <td>{{ $loan->due_on->format('j M Y') }}</td>
                <td>@if($loan->returned_on)<span class="badge-secondary">Returned {{ $loan->returned_on->format('j M') }}</span>@elseif($loan->isOverdue())<span class="badge-danger">{{ $loan->daysOverdue() }} days overdue</span>@else<span class="badge-success">On loan</span>@endif</td>
                <td class="num">{{ $loan->returned_on ? number_format((float) $loan->fine_amount, 2) : ($loan->isOverdue() ? '≈ ' . number_format($loan->daysOverdue() * (float) $institution->setting('library_fine_per_day'), 2) : '—') }}</td>
            </tr>
        @endforeach</tbody>
    </table></div>
@endif
@endsection
