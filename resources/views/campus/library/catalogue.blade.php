@extends('layouts.app')
@section('title', 'Library catalogue · ' . institution_name())
@section('content')
<x-page-header eyebrow="Library" title="Catalogue" subtitle="See what the library holds and whether a copy is free. Borrow at the library desk.">
    <a href="{{ route('library.mine') }}" class="btn-secondary"><x-icon name="book-marked" class="h-4 w-4" /> My loans</a>
</x-page-header>
<form method="GET" class="mb-5 flex max-w-xl gap-2" role="search"><label for="q" class="sr-only">Search</label><input id="q" name="q" value="{{ $search }}" class="form-input" placeholder="Title, author or ISBN"><button class="btn-primary" type="submit">Search</button></form>
@if($books->isEmpty())
    <x-empty title="{{ $search ? 'No matching titles' : 'The catalogue is empty' }}" icon="library" />
@else
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Title</th><th>Author</th><th>Shelf</th><th>Availability</th></tr></thead>
        <tbody>@foreach($books as $book)
            <tr><td class="font-medium text-ink">{{ $book->title }}</td><td>{{ $book->author }}</td><td>{{ $book->shelf ?: '—' }}</td><td>@if($book->copies_available > 0)<span class="badge-success">{{ $book->copies_available }} available</span>@else<span class="badge-warning">All on loan</span>@endif</td></tr>
        @endforeach</tbody>
    </table></div>
    <div class="mt-4">{{ $books->links() }}</div>
@endif
@endsection
