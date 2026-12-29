<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\CalendarEntry;
use App\Models\Event;
use App\Models\Timetable;

class CalendarController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        abort_unless($user->university_id, 404);
        $entries = CalendarEntry::where('university_id', $user->university_id)->where('starts_on', '>=', now()->subMonths(1))->orderBy('starts_on')->get();
        $events = Event::where('university_id', $user->university_id)->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->limit(20)->get();

        $exams = collect();
        if ($user->isStudent() && $user->student) {
            $exams = Timetable::with('course')->where('entry_type', 'exam')->whereIn('course_id', $user->student->enrollments()->where('status', 'enrolled')->pluck('course_id'))->orderBy('exam_date')->get();
        } elseif ($user->isLecturer() && $user->lecturer) {
            $exams = Timetable::with('course')->where('entry_type', 'exam')->where('lecturer_id', $user->lecturer->id)->orderBy('exam_date')->get();
        }

        return view('portal.calendar', compact('entries', 'events', 'exams'));
    }
}
