@extends('layouts.app')
@section('title', 'Library · ' . institution_name())
@section('content')
<x-page-header eyebrow="Campus services" title="Library" subtitle="Catalogue, loans and returns. Loans last {{ $institution->setting('library_loan_days') }} days; overdue books are fined {{ number_format((float) $institution->setting('library_fine_per_day'), 2) }} {{ $institution->setting('currency') }} a day (change this in Settings)." />

<div class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <div class="stat-card"><p class="stat-label">Titles</p><p class="stat-value">{{ number_format($stats['titles']) }}</p></div>
    <div class="stat-card"><p class="stat-label">Copies</p><p class="stat-value">{{ number_format($stats['copies']) }}</p></div>
    <div class="stat-card"><p class="stat-label">On loan</p><p class="stat-value">{{ number_format($stats['on_loan']) }}</p></div>
    <div class="stat-card"><p class="stat-label">Overdue</p><p class="stat-value {{ $overdueCount ? 'text-danger-700' : '' }}">{{ number_format($overdueCount) }}</p></div>
</div>

<div class="grid gap-6 xl:grid-cols-[1fr_22rem]">
    <div class="space-y-8">
        <section aria-labelledby="loans-title">
            <h2 id="loans-title" class="section-title mb-3">Books on loan</h2>
            @if($outstanding->isEmpty())
                <x-empty title="Nothing on loan" icon="book-open" />
            @else
                <div class="table-wrap"><table class="data-table">
                    <thead><tr><th>Title</th><th>Borrower</th><th>Due</th><th class="text-right">Return</th></tr></thead>
                    <tbody>@foreach($outstanding as $loan)
                        <tr>
                            <td class="font-medium text-ink">{{ $loan->book?->title }}</td>
                            <td>{{ $loan->borrower?->name }}</td>
                            <td class="whitespace-nowrap">@if($loan->isOverdue())<span class="badge-danger">{{ $loan->daysOverdue() }} days overdue</span>@else{{ $loan->due_on->format('j M Y') }}@endif</td>
                            <td class="text-right"><form method="POST" action="{{ route('library.loans.return', $loan) }}">@csrf<button class="btn-secondary btn-sm" type="submit"><x-icon name="undo-2" class="h-4 w-4" /> Mark returned</button></form></td>
                        </tr>
                    @endforeach</tbody>
                </table></div>
            @endif
        </section>

        <section aria-labelledby="cat-title">
            <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
                <h2 id="cat-title" class="section-title">Catalogue</h2>
                <form method="GET" class="flex gap-2" role="search"><label for="q" class="sr-only">Search the catalogue</label><input id="q" name="q" value="{{ $search }}" class="form-input w-64" placeholder="Title, author or ISBN"><button class="btn-secondary" type="submit"><x-icon name="search" class="h-4 w-4" /><span class="sr-only">Search</span></button></form>
            </div>
            @if($books->isEmpty())
                <x-empty title="{{ $search ? 'No matching titles' : 'The catalogue is empty' }}" icon="library" />
            @else
                <div class="table-wrap"><table class="data-table">
                    <thead><tr><th>Title</th><th>Author</th><th>ISBN</th><th>Shelf</th><th class="num">Available</th></tr></thead>
                    <tbody>@foreach($books as $book)
                        <tr><td class="font-medium text-ink">{{ $book->title }}@if($book->category)<span class="block text-xs font-normal text-ink-muted">{{ $book->category }}</span>@endif</td><td>{{ $book->author }}</td><td class="tabular-nums">{{ $book->isbn ?: '—' }}</td><td>{{ $book->shelf ?: '—' }}</td><td class="num">{{ $book->copies_available }} / {{ $book->copies_total }}</td></tr>
                    @endforeach</tbody>
                </table></div>
                <div class="mt-4">{{ $books->links() }}</div>
            @endif
        </section>
    </div>

    <aside class="space-y-6">
        <form method="POST" action="{{ route('library.issue') }}" class="card">
            @csrf
            <div class="card-header"><h2 class="card-title">Issue a book</h2></div>
            <div class="card-body space-y-4">
                <div><label class="form-label" for="borrower">Borrower</label><input id="borrower" name="borrower" value="{{ old('borrower') }}" class="form-input" required placeholder="Student number, staff ID or email">@error('borrower')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="book">Title</label><select id="book" name="library_book_id" class="form-input" required><option value="">Select a title</option>@foreach($books->where('copies_available', '>', 0) as $book)<option value="{{ $book->id }}">{{ $book->title }} ({{ $book->copies_available }} left)</option>@endforeach</select>@error('library_book_id')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="due_on">Due date <span class="font-normal text-ink-muted">(optional)</span></label><input id="due_on" type="date" name="due_on" class="form-input"></div>
                <button class="btn-primary w-full" type="submit">Issue</button>
            </div>
        </form>
        <form method="POST" action="{{ route('library.books.store') }}" class="card">
            @csrf
            <div class="card-header"><h2 class="card-title">Add to catalogue</h2></div>
            <div class="card-body space-y-3">
                <div><label class="form-label" for="title">Title</label><input id="title" name="title" class="form-input" required value="{{ old('title') }}"></div>
                <div><label class="form-label" for="author">Author</label><input id="author" name="author" class="form-input" required value="{{ old('author') }}"></div>
                <div class="grid grid-cols-2 gap-3"><div><label class="form-label" for="isbn">ISBN</label><input id="isbn" name="isbn" class="form-input" value="{{ old('isbn') }}">@error('isbn')<p class="form-error">{{ $message }}</p>@enderror</div><div><label class="form-label" for="copies">Copies</label><input id="copies" type="number" min="1" name="copies_total" value="{{ old('copies_total', 1) }}" class="form-input" required></div></div>
                <div class="grid grid-cols-2 gap-3"><div><label class="form-label" for="category">Subject</label><input id="category" name="category" class="form-input" value="{{ old('category') }}"></div><div><label class="form-label" for="shelf">Shelf</label><input id="shelf" name="shelf" class="form-input" value="{{ old('shelf') }}"></div></div>
                <div><label class="form-label" for="year">Year published</label><input id="year" type="number" name="publication_year" class="form-input" value="{{ old('publication_year') }}"></div>
                <button class="btn-secondary w-full" type="submit"><x-icon name="plus" class="h-4 w-4" /> Add title</button>
            </div>
        </form>
    </aside>
</div>
@endsection
