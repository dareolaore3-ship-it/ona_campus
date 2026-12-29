{{-- Shared weekly grid + exam list. Expects $grid (day => entries), $exams, $classCount, optional $showLecturer (bool) and $showStudents (bool). --}}
@php($showLecturer = $showLecturer ?? true)
<section aria-labelledby="week-title" class="mb-10">
    <div class="mb-3 flex items-baseline justify-between gap-4">
        <h2 id="week-title" class="section-title">Weekly classes</h2>
        <span class="text-sm text-ink-muted">{{ $classCount }} {{ \Illuminate\Support\Str::plural('class', $classCount) }} a week</span>
    </div>
    @if($classCount === 0)
        <x-empty title="No classes scheduled yet" icon="calendar-range">Slots appear here as soon as the timetable office publishes them for your courses.</x-empty>
    @else
        <ol class="week-grid" role="list">
            @foreach($grid as $day => $entries)
                <li class="week-day {{ $entries->isEmpty() ? 'is-free' : '' }} {{ now()->format('l') === $day ? 'is-today' : '' }}">
                    <h3 class="week-day-title">{{ $day }}@if(now()->format('l') === $day)<span class="week-today">Today</span>@endif</h3>
                    @if($entries->isEmpty())
                        <p class="week-free">No classes</p>
                    @else
                        <ul class="space-y-2" role="list">
                            @foreach($entries as $entry)
                                <li class="week-slot">
                                    <p class="week-slot-time">{{ $entry->slotLabel() }}</p>
                                    <p class="week-slot-code">{{ $entry->course?->code }}</p>
                                    <p class="week-slot-name" title="{{ $entry->course?->name }}">{{ $entry->course?->name }}</p>
                                    <p class="week-slot-meta"><x-icon name="map-pin" class="h-3 w-3 shrink-0" /><span>{{ $entry->venue ?: 'Venue to be announced' }}</span></p>
                                    @if($showLecturer)<p class="week-slot-meta"><x-icon name="user-round" class="h-3 w-3 shrink-0" /><span>{{ $entry->lecturer?->user?->name ?? 'Lecturer to be announced' }}</span></p>@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
</section>

<section aria-labelledby="exam-title">
    <h2 id="exam-title" class="section-title mb-3">Examinations</h2>
    @if($exams->isEmpty())
        <x-empty title="No examinations scheduled" icon="notebook-pen">Exam sittings are listed here once the examination timetable is released.</x-empty>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th scope="col">Date</th><th scope="col">Time</th><th scope="col">Course</th><th scope="col">Venue</th></tr></thead>
                <tbody>
                    @foreach($exams as $e)
                        <tr>
                            <td class="whitespace-nowrap">{{ $e->exam_date ? $e->exam_date->format('D j M Y') : $e->day }}</td>
                            <td class="tabular-nums whitespace-nowrap">{{ $e->slotLabel() }}</td>
                            <td><span class="font-medium text-ink">{{ $e->course?->code }}</span> <span class="text-ink-muted">{{ $e->course?->name }}</span></td>
                            <td>{{ $e->venue }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
