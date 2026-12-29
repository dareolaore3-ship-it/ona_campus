<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\CalendarEntry;
use App\Models\Event;
use App\Models\Timetable;
use App\Services\Academic\AcademicCalendar;
use Illuminate\Support\Carbon;

/**
 * Role-scoped academic calendar: published key dates for the user's audience,
 * the session and term boundaries, the user's examinations and upcoming events.
 */
class CalendarController extends Controller
{
    public function index(AcademicCalendar $calendar)
    {
        $user = auth()->user();
        abort_unless($user->university_id, 404);
        $id = $user->university_id;
        $from = now()->subMonth()->startOfDay();

        $dates = CalendarEntry::where('university_id', $id)->visibleTo($user)
            ->where(fn ($q) => $q->where('starts_on', '>=', $from)->orWhere('ends_on', '>=', $from))
            ->orderBy('starts_on')->get()
            ->map(fn ($e) => ['date' => $e->starts_on, 'until' => $e->ends_on, 'title' => $e->title, 'note' => $e->description, 'category' => $e->category, 'label' => CalendarEntry::CATEGORIES[$e->category] ?? ucfirst($e->category)]);

        // Session and term boundaries come from the academic structure itself.
        $terms = AcademicTerm::with('session')->where('university_id', $id)
            ->where(fn ($q) => $q->where('starts_on', '>=', $from)->orWhere('ends_on', '>=', $from))->get();
        foreach ($terms as $term) {
            if ($term->starts_on) {
                $dates->push(['date' => $term->starts_on, 'until' => $term->ends_on, 'title' => $term->name . ' · ' . $term->session?->name, 'note' => $term->registration_open ? 'Course registration is open.' : null, 'category' => 'session', 'label' => 'Term']);
            }
        }
        $sessions = AcademicSession::where('university_id', $id)->whereNotNull('starts_on')->where(fn ($q) => $q->where('starts_on', '>=', $from)->orWhere('ends_on', '>=', $from))->get();
        foreach ($sessions as $session) {
            $dates->push(['date' => $session->starts_on, 'until' => $session->ends_on, 'title' => $session->name . ' session', 'note' => null, 'category' => 'session', 'label' => 'Session']);
        }

        $exams = collect();
        if ($user->isStudent() && $user->student) {
            $exams = Timetable::with('course')->where('entry_type', 'exam')->where('academic_year', $calendar->currentAcademicYear($id))
                ->whereIn('course_id', $user->student->enrollments()->where('status', 'enrolled')->pluck('course_id'))->orderBy('exam_date')->get();
        } elseif ($user->isLecturer() && $user->lecturer) {
            $exams = Timetable::with('course')->where('entry_type', 'exam')->where('academic_year', $calendar->currentAcademicYear($id))
                ->where('lecturer_id', $user->lecturer->id)->orderBy('exam_date')->get();
        }
        foreach ($exams as $exam) {
            if ($exam->exam_date) {
                $dates->push(['date' => $exam->exam_date, 'until' => null, 'title' => "{$exam->course?->code} examination", 'note' => $exam->slotLabel() . ' · ' . $exam->venue, 'category' => 'exam', 'label' => 'Your exam']);
            }
        }

        $months = $dates->filter(fn ($d) => $d['date'] instanceof Carbon || $d['date'] instanceof \DateTimeInterface)
            ->sortBy(fn ($d) => $d['date']->format('Y-m-d'))
            ->groupBy(fn ($d) => $d['date']->format('F Y'));
        $next = $dates->filter(fn ($d) => $d['date']->isToday() || $d['date']->isFuture() || ($d['until'] && $d['until']->isFuture()))
            ->sortBy(fn ($d) => $d['date']->format('Y-m-d'))->first();

        $events = Event::where('university_id', $id)->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->limit(8)->get();
        $term = $calendar->currentTerm($id);

        return view('portal.calendar', compact('months', 'next', 'events', 'term'));
    }
}
