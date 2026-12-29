@extends('layouts.app')
@section('title', 'Announcements · ' . institution_name())
@section('content')
<div class="animate-fade-in">
    <div class="page-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div><h1 class="page-title">Announcements</h1><p class="page-subtitle">Publish notices to students, parents or staff at {{ institution_name() }}.</p></div>
        <a href="#new-announcement" class="btn-primary btn-sm self-start">New announcement</a>
    </div>
    <details id="new-announcement" class="card mb-6 p-6" @if($errors->any()) open @endif>
        <summary class="cursor-pointer text-base font-bold text-secondary-900">Write an announcement</summary>
        <form method="POST" action="{{ route('universityadmin.announcements.store') }}" class="mt-5 grid gap-4 md:grid-cols-2">
            @csrf
            <div class="md:col-span-2"><label for="ann-title" class="form-label">Title</label><input id="ann-title" name="title" value="{{ old('title') }}" class="form-input w-full" required maxlength="255">@error('title')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div class="md:col-span-2"><label for="ann-content" class="form-label">Message</label><textarea id="ann-content" name="content" rows="5" class="form-input w-full" required maxlength="10000">{{ old('content') }}</textarea>@error('content')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label for="ann-audience" class="form-label">Who should see it</label><select id="ann-audience" name="target_audience" class="form-input w-full">@foreach(['all' => 'Everyone', 'students' => 'Students', 'parents' => 'Parents', 'lecturers' => 'Lecturers', 'admin' => 'Administrators'] as $value => $label)<option value="{{ $value }}" @selected(old('target_audience', 'all') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="ann-type" class="form-label">Type</label><select id="ann-type" name="type" class="form-input w-full">@foreach(['general', 'academic', 'administrative', 'event', 'urgent'] as $value)<option value="{{ $value }}" @selected(old('type', 'general') === $value)>{{ ucfirst($value) }}</option>@endforeach</select></div>
            <div><label for="ann-priority" class="form-label">Priority</label><select id="ann-priority" name="priority" class="form-input w-full">@foreach(['low', 'normal', 'high', 'urgent'] as $value)<option value="{{ $value }}" @selected(old('priority', 'normal') === $value)>{{ ucfirst($value) }}</option>@endforeach</select></div>
            <div><label for="ann-status" class="form-label">Status</label><select id="ann-status" name="status" class="form-input w-full"><option value="published" @selected(old('status', 'published') === 'published')>Publish now (notifies the audience)</option><option value="draft" @selected(old('status') === 'draft')>Save as draft</option></select></div>
            <div><label for="ann-expires" class="form-label">Expires on <span class="font-normal text-secondary-400">(optional)</span></label><input id="ann-expires" type="date" name="expires_at" value="{{ old('expires_at') }}" class="form-input w-full">@error('expires_at')<p class="form-error">{{ $message }}</p>@enderror</div>
            <label class="flex items-center gap-2 text-sm md:col-span-2"><input type="checkbox" name="is_public" value="1" class="form-check" @checked(old('is_public'))> Also show on the institution's public page (audience “All” only)</label>
            <div class="md:col-span-2"><button type="submit" class="btn-primary">Save announcement</button></div>
        </form>
    </details>
    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Title</th><th>Type</th><th>Audience</th><th>Priority</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                    @forelse($announcements as $announcement)
                        <tr>
                            <td class="text-sm font-medium text-secondary-800">{{ $announcement->title }}</td>
                            <td class="text-sm capitalize">{{ $announcement->type }}</td>
                            <td class="text-sm capitalize">{{ $announcement->target_audience }}</td>
                            <td><span class="badge-{{ $announcement->getPriorityColor() }}">{{ ucfirst($announcement->priority) }}</span></td>
                            <td><span class="badge-{{ $announcement->status == 'published' ? 'success' : 'warning' }}">{{ ucfirst($announcement->status) }}</span></td>
                            <td class="text-sm">{{ $announcement->created_at->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-8 text-secondary-400">No announcements found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $announcements->links() }}</div>
    </div>
</div>
@endsection
