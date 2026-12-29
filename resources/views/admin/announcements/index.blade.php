@extends('layouts.app')
@section('title', 'Announcements · ' . institution_name())
@php $audiences = ['all' => 'Everyone', 'students' => 'Students', 'parents' => 'Parents', 'lecturers' => 'Lecturers', 'admin' => 'Administrators']; @endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Communication" title="Announcements" :subtitle="'Publish notices to students, parents or staff at ' . institution_name() . '. Publishing notifies the chosen audience.'">
        <a href="#new-announcement" class="btn-primary"><x-icon name="megaphone" class="h-4 w-4" /> New announcement</a>
    </x-page-header>

    @if($announcements->isEmpty())
        <x-empty title="No announcements yet" icon="megaphone">Write the first one below. Published notices appear on each audience's dashboard and in their notifications.</x-empty>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Announcements</caption>
                <thead><tr><th scope="col">Announcement</th><th scope="col">Audience</th><th scope="col">Priority</th><th scope="col">Status</th><th scope="col">Posted</th></tr></thead>
                <tbody>
                    @foreach($announcements as $announcement)
                        <tr>
                            <td class="max-w-md"><span class="font-medium text-ink">{{ $announcement->title }}</span><span class="block text-xs capitalize text-ink-muted">{{ $announcement->type }}@if($announcement->user) · {{ $announcement->user->name }}@endif</span></td>
                            <td class="whitespace-nowrap">{{ $audiences[$announcement->target_audience] ?? ucfirst((string) $announcement->target_audience) }}</td>
                            <td><span class="badge-{{ $announcement->getPriorityColor() }}">{{ ucfirst($announcement->priority) }}</span></td>
                            <td><x-status-badge :status="$announcement->status" /></td>
                            <td class="whitespace-nowrap">{{ $announcement->created_at->format('j M Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $announcements->links() }}
    @endif

    <section id="new-announcement" class="card scroll-mt-24" aria-labelledby="new-ann-h">
        <div class="card-header"><h2 id="new-ann-h" class="card-title">Write an announcement</h2><span class="text-xs text-ink-muted">Drafts are not sent to anyone</span></div>
        <form method="POST" action="{{ route('universityadmin.announcements.store') }}" class="card-body space-y-5">
            @csrf
            @if($errors->any())<div class="alert-danger" role="alert"><x-icon name="circle-alert" class="h-5 w-5 shrink-0" /><span>The announcement was not saved. Check the fields below.</span></div>@endif
            <div><label for="ann-title" class="form-label">Title</label><input id="ann-title" name="title" value="{{ old('title') }}" class="form-input" required maxlength="255">@error('title')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label for="ann-content" class="form-label">Message</label><textarea id="ann-content" name="content" rows="5" class="form-input" required maxlength="10000">{{ old('content') }}</textarea>@error('content')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div class="field-grid lg:grid-cols-3">
                <div><label for="ann-audience" class="form-label">Who should see it</label><select id="ann-audience" name="target_audience" class="form-input">@foreach($audiences as $value => $label)<option value="{{ $value }}" @selected(old('target_audience', 'all') === $value)>{{ $label }}</option>@endforeach</select></div>
                <div><label for="ann-type" class="form-label">Type</label><select id="ann-type" name="type" class="form-input">@foreach(['general', 'academic', 'administrative', 'event', 'urgent'] as $value)<option value="{{ $value }}" @selected(old('type', 'general') === $value)>{{ ucfirst($value) }}</option>@endforeach</select></div>
                <div><label for="ann-priority" class="form-label">Priority</label><select id="ann-priority" name="priority" class="form-input">@foreach(['low', 'normal', 'high', 'urgent'] as $value)<option value="{{ $value }}" @selected(old('priority', 'normal') === $value)>{{ ucfirst($value) }}</option>@endforeach</select></div>
                <div><label for="ann-status" class="form-label">Status</label><select id="ann-status" name="status" class="form-input"><option value="published" @selected(old('status', 'published') === 'published')>Publish now and notify</option><option value="draft" @selected(old('status') === 'draft')>Save as draft</option></select></div>
                <div><label for="ann-expires" class="form-label">Expires on <span class="font-normal text-ink-muted">(optional)</span></label><input id="ann-expires" type="date" name="expires_at" value="{{ old('expires_at') }}" class="form-input">@error('expires_at')<p class="form-error">{{ $message }}</p>@enderror</div>
            </div>
            <label class="flex items-start gap-3 text-sm text-ink-soft"><input type="checkbox" name="is_public" value="1" class="form-check mt-0.5" @checked(old('is_public'))> <span>Also show on the institution's public website <span class="text-ink-muted">(only when the audience is Everyone)</span></span></label>
            <button type="submit" class="btn-primary">Save announcement</button>
        </form>
    </section>
</div>
@endsection
