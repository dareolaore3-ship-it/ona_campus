@extends('layouts.app')
@section('title', 'Accommodation · ' . institution_name())
@section('content')
<x-page-header eyebrow="Campus services" title="Accommodation" subtitle="Hostels, rooms and allocations for {{ $year }}. A student holds one room per session, rooms never go over capacity, and single-sex hostels only take matching students." />

<div class="grid gap-6 xl:grid-cols-[1fr_22rem]">
    <div class="space-y-6">
        @forelse($hostels as $hostel)
            <section class="card" aria-labelledby="h-{{ $hostel->id }}">
                <div class="card-header">
                    <div><h2 id="h-{{ $hostel->id }}" class="card-title">{{ $hostel->name }}</h2><p class="text-xs text-ink-muted">{{ \App\Models\Hostel::GENDERS[$hostel->gender] }} · {{ $hostel->rooms->sum('capacity') }} beds · {{ $hostel->rooms->sum('occupied') }} occupied @if($hostel->warden_name)· Warden {{ $hostel->warden_name }}@endif</p></div>
                </div>
                <div class="card-body">
                    @if($hostel->rooms->isEmpty())
                        <p class="text-sm text-ink-muted">No rooms yet.</p>
                    @else
                        <ul class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-6" role="list">
                            @foreach($hostel->rooms as $room)
                                @php($full = $room->occupied >= $room->capacity)
                                <li class="rounded-md border p-2.5 text-center {{ $full ? 'border-line bg-paper' : 'border-primary-200 bg-primary-50/50' }}">
                                    <p class="text-sm font-semibold text-ink">{{ $room->number }}</p>
                                    <p class="text-xs {{ $full ? 'text-ink-muted' : 'text-primary-700' }}">{{ $room->occupied }}/{{ $room->capacity }}{{ $full ? ' · full' : '' }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <form method="POST" action="{{ route('accommodation.rooms.store', $hostel) }}" class="mt-4 flex flex-wrap items-end gap-2">@csrf
                        <div><label class="form-label" for="num-{{ $hostel->id }}">Room</label><input id="num-{{ $hostel->id }}" name="number" class="form-input w-28" required></div>
                        <div><label class="form-label" for="cap-{{ $hostel->id }}">Beds</label><input id="cap-{{ $hostel->id }}" type="number" min="1" max="50" name="capacity" class="form-input w-24" required></div>
                        <div><label class="form-label" for="fee-{{ $hostel->id }}">Annual fee</label><input id="fee-{{ $hostel->id }}" type="number" min="0" step="0.01" name="annual_fee" class="form-input w-32"></div>
                        <button class="btn-secondary" type="submit"><x-icon name="plus" class="h-4 w-4" /> Add room</button>
                    </form>
                </div>
            </section>
        @empty
            <x-empty title="No hostels yet" icon="bed-double">Add a hostel to start allocating rooms.</x-empty>
        @endforelse

        <section aria-labelledby="alloc-title">
            <h2 id="alloc-title" class="section-title mb-3">Current allocations</h2>
            @if($allocations->isEmpty())
                <x-empty title="No students allocated for {{ $year }}" icon="users" />
            @else
                <div class="table-wrap"><table class="data-table">
                    <thead><tr><th>Student</th><th>Hostel</th><th>Room</th><th>Since</th><th class="text-right"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>@foreach($allocations as $a)
                        <tr><td class="font-medium text-ink">{{ $a->student?->user?->name }} <span class="text-xs font-normal text-ink-muted">{{ $a->student?->student_id }}</span></td><td>{{ $a->room?->hostel?->name }}</td><td>{{ $a->room?->number }}</td><td>{{ $a->created_at->format('j M Y') }}</td>
                        <td class="text-right"><form method="POST" action="{{ route('accommodation.vacate', $a) }}" onsubmit="return confirm('Vacate this room?')">@csrf<button class="btn-ghost btn-sm" type="submit">Vacate</button></form></td></tr>
                    @endforeach</tbody>
                </table></div>
            @endif
        </section>
    </div>

    <aside class="space-y-6">
        <form method="POST" action="{{ route('accommodation.allocate') }}" class="card">@csrf
            <div class="card-header"><h2 class="card-title">Allocate a room</h2></div>
            <div class="card-body space-y-4">
                <div><label class="form-label" for="student">Student number</label><input id="student" name="student" value="{{ old('student') }}" class="form-input" required>@error('student')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="room">Room</label><select id="room" name="hostel_room_id" class="form-input" required><option value="">Select a room</option>@foreach($hostels as $hostel)<optgroup label="{{ $hostel->name }}">@foreach($hostel->rooms->filter(fn ($r) => $r->is_available && $r->occupied < $r->capacity) as $room)<option value="{{ $room->id }}">Room {{ $room->number }} ({{ $room->capacity - $room->occupied }} free)</option>@endforeach</optgroup>@endforeach</select>@error('hostel_room_id')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="ay">Session</label><input id="ay" name="academic_year" value="{{ old('academic_year', $year) }}" class="form-input" required></div>
                <button class="btn-primary w-full" type="submit">Allocate</button>
            </div>
        </form>
        <form method="POST" action="{{ route('accommodation.hostels.store') }}" class="card">@csrf
            <div class="card-header"><h2 class="card-title">Add a hostel</h2></div>
            <div class="card-body space-y-3">
                <div><label class="form-label" for="hname">Name</label><input id="hname" name="name" class="form-input" required>@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="hgender">Residents</label><select id="hgender" name="gender" class="form-input">@foreach(\App\Models\Hostel::GENDERS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div><label class="form-label" for="warden">Warden</label><input id="warden" name="warden_name" class="form-input"></div>
                <button class="btn-secondary w-full" type="submit">Add hostel</button>
            </div>
        </form>
    </aside>
</div>
@endsection
