@extends('layouts.app')
@section('title', 'Register · ' . $session->course->code)
@php($breadcrumbs = ['Registers' => route('lecturer.registers'), $session->course->code . ' · ' . $session->date->format('j M') => null])
@section('content')
<x-page-header :eyebrow="$session->course->code . ' · ' . $session->academic_year" :title="$session->date->format('l j F Y')" :subtitle="$session->topic ?: 'Class register'" />
@if($students->isEmpty())
    <x-empty title="No registered students" icon="users" />
@elseif(! $session->closed_at)
    <form method="POST" action="{{ route('lecturer.registers.mark', $session) }}" x-data="{ all(v) { $root.querySelectorAll('input[type=radio][value='+v+']').forEach(r => r.checked = true) } }">
        @csrf
        <div class="mb-3 flex flex-wrap items-center gap-2 text-sm"><span class="text-ink-muted">Mark everyone:</span><button type="button" class="btn-secondary btn-sm" @click="all('present')">Present</button><button type="button" class="btn-ghost btn-sm" @click="all('absent')">Absent</button></div>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Student</th>@foreach($statuses as $label)<th class="text-center">{{ $label }}</th>@endforeach</tr></thead><tbody>
            @foreach($students as $student)
                <tr><td><span class="font-medium text-ink">{{ $student->user->name }}</span><span class="block text-xs">{{ $student->student_id }}</span></td>
                    @foreach($statuses as $key => $label)
                        <td class="text-center"><input type="radio" name="statuses[{{ $student->id }}]" value="{{ $key }}" class="h-5 w-5 border-line text-primary-700 focus:ring-primary-600" @checked($key === 'present') aria-label="{{ $label }}: {{ $student->user->name }}"></td>
                    @endforeach
                </tr>
            @endforeach
        </tbody></table></div>
        <button class="btn-primary mt-4">Save register</button>
    </form>
@else
    <div class="alert-info mb-4"><x-icon name="lock" class="h-5 w-5 shrink-0" /><span>This register was saved {{ $session->closed_at->diffForHumans() }}. Changes are recorded as corrections with your reason.</span></div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Student</th><th>Status</th><th>Correct</th></tr></thead><tbody>
        @foreach($students as $student)
            @php($rec = $records[$student->id] ?? null)
            <tr><td><span class="font-medium text-ink">{{ $student->user->name }}</span><span class="block text-xs">{{ $student->student_id }}</span></td>
                <td>@if($rec)<x-status-badge :status="$rec->status" />@if($rec->corrections->isNotEmpty())<span class="ml-1 text-xs text-ink-muted">corrected</span>@endif @else<span class="text-xs text-ink-muted">Not on register</span>@endif</td>
                <td>@if($rec)<form method="POST" action="{{ route('lecturer.attendance.correct', $rec) }}" class="flex flex-wrap gap-2">@csrf
                    <select name="status" class="form-input !min-h-8 !py-1 w-28" aria-label="New status">@foreach($statuses as $k => $v)<option value="{{ $k }}" @selected($rec->status === $k)>{{ $v }}</option>@endforeach</select>
                    <input name="reason" required minlength="5" class="form-input !min-h-8 w-44" placeholder="Reason" aria-label="Reason"><button class="btn-secondary btn-sm">Save</button></form>@endif</td></tr>
        @endforeach
    </tbody></table></div>
@endif
@endsection
