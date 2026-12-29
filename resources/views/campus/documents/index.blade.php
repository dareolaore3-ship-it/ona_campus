@extends('layouts.app')
@section('title', 'Documents · ' . institution_name())
@section('content')
<x-page-header eyebrow="Records" title="Documents" subtitle="{{ $canManage ? 'Policies, forms and student records. Each file is shown only to the audience you choose.' : 'Handbooks, forms and documents the institution has shared with you.' }}" />
<div class="grid gap-6 {{ $canManage ? 'xl:grid-cols-[1fr_22rem]' : '' }}">
    <div>
        @if($documents->isEmpty())
            <x-empty title="No documents yet" icon="files" />
        @else
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Document</th><th>Category</th>@if($canManage)<th>Audience</th>@endif<th>Added</th><th class="text-right"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>@foreach($documents as $d)
                    <tr>
                        <td><p class="font-medium text-ink">{{ $d->title }}</p><p class="text-xs text-ink-muted">{{ $d->original_name }} · {{ number_format($d->size / 1024, 0) }} KB{{ $d->student ? ' · ' . $d->student->user?->name : '' }}</p></td>
                        <td>{{ \App\Models\Document::CATEGORIES[$d->category] ?? $d->category }}</td>
                        @if($canManage)<td><span class="badge-secondary">{{ ['staff' => 'Staff', 'student' => 'Student + parents', 'community' => 'Everyone'][$d->visibility] }}</span></td>@endif
                        <td class="whitespace-nowrap">{{ $d->created_at->format('j M Y') }}</td>
                        <td class="text-right"><div class="flex justify-end gap-1"><a class="btn-secondary btn-sm" href="{{ route('documents.download', $d) }}"><x-icon name="download" class="h-4 w-4" /> Download</a>
                            @if($canManage)<form method="POST" action="{{ route('documents.destroy', $d) }}" onsubmit="return confirm('Delete this document?')">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-danger-700" type="submit"><x-icon name="trash-2" class="h-4 w-4" /><span class="sr-only">Delete</span></button></form>@endif</div></td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            <div class="mt-4">{{ $documents->links() }}</div>
        @endif
    </div>
    @if($canManage)
        <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="card h-fit" x-data="{ vis: '{{ old('visibility', 'community') }}' }">@csrf
            <div class="card-header"><h2 class="card-title">Upload a document</h2></div>
            <div class="card-body space-y-3">
                <div><label class="form-label" for="d-title">Title</label><input id="d-title" name="title" class="form-input" required value="{{ old('title') }}"></div>
                <div><label class="form-label" for="d-cat">Category</label><select id="d-cat" name="category" class="form-input">@foreach(\App\Models\Document::CATEGORIES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div><label class="form-label" for="d-vis">Who can see it</label><select id="d-vis" name="visibility" class="form-input" x-model="vis">@foreach(\App\Models\Document::VISIBILITY as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div x-show="vis === 'student'" x-cloak><label class="form-label" for="d-stu">Student number</label><input id="d-stu" name="student_number" class="form-input" value="{{ old('student_number') }}">@error('student_number')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="d-file">File</label><input id="d-file" type="file" name="file" class="form-input !py-1.5" required><p class="form-help">PDF, Word, Excel, image or text · up to 10 MB. Stored privately.</p>@error('file')<p class="form-error">{{ $message }}</p>@enderror</div>
                <button class="btn-primary w-full" type="submit"><x-icon name="upload" class="h-4 w-4" /> Upload</button>
            </div>
        </form>
    @endif
</div>
@endsection
