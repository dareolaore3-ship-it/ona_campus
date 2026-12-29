@extends('layouts.app')
@section('title', 'Notification preferences')
@php($breadcrumbs = ['Notifications' => route('notifications.index'), 'Preferences' => null])
@section('content')
<x-page-header eyebrow="Inbox" title="Notification preferences" subtitle="Choose what reaches you in the app and by email. Duplicate alerts for the same event are always suppressed." />
@unless($mailReady)<div class="alert-info mb-6 max-w-3xl"><x-icon name="info" class="h-5 w-5 shrink-0" /><span>Email delivery is not configured on this installation yet, so email choices are saved but nothing is emailed until an administrator sets up a mail server.</span></div>@endunless
<form method="POST" action="{{ route('notifications.preferences.update') }}" class="max-w-3xl">
    @csrf @method('PUT')
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Topic</th><th class="text-center">In app</th><th class="text-center">Email</th></tr></thead><tbody>
        @foreach($categories as $key => $label)
            @php($p = $prefs[$key] ?? null)
            <tr><td class="font-medium text-ink">{{ $label }}</td>
                <td class="text-center"><input type="checkbox" name="prefs[{{ $key }}][in_app]" value="1" class="form-check" @checked($p?->in_app ?? true) aria-label="{{ $label }} in app"></td>
                <td class="text-center"><input type="checkbox" name="prefs[{{ $key }}][email]" value="1" class="form-check" @checked($p?->email ?? false) aria-label="{{ $label }} by email"></td></tr>
        @endforeach
    </tbody></table></div>
    <button class="btn-primary mt-4">Save preferences</button>
</form>
@endsection
