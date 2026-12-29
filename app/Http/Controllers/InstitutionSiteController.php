<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\CalendarEntry;
use App\Models\Course;
use App\Models\Department;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Post;
use App\Models\Programme;
use App\Models\University;
use App\Support\CampusPhotos;

/**
 * The institution's public website: every section is read from that
 * institution's own records (programmes, departments, posts, events, gallery,
 * public announcements and calendar). Nothing is invented; empty sections say so
 * or are left out.
 */
class InstitutionSiteController extends Controller
{
    private function institution(string $slug): University
    {
        return InstitutionPublicController::publicInstitution($slug);
    }

    private function posts(University $institution, ?string $type = null)
    {
        return Post::withoutGlobalScope('institution')->where('university_id', $institution->id)->published()
            ->when($type, fn ($q) => $q->where('type', $type))->latest('published_at');
    }

    private function publicAnnouncements(University $institution)
    {
        return Announcement::withoutGlobalScope('institution')->where('university_id', $institution->id)->where('is_public', true)
            ->where('status', 'published')->latest('publish_at')->latest();
    }

    private function publicEvents(University $institution)
    {
        return Event::withoutInstitutionScope()->where('university_id', $institution->id)->where('is_public', true)->published();
    }

    private function admissionsOpen(University $institution): bool
    {
        return (bool) $institution->setting('admissions_open')
            && Programme::withoutGlobalScope('institution')->where('university_id', $institution->id)->where('is_active', true)->where('admissions_open', true)->exists();
    }

    private function programmes(University $institution)
    {
        return Programme::withoutGlobalScope('institution')
            ->with(['department' => fn ($q) => $q->withoutGlobalScope('institution')->with(['faculty' => fn ($f) => $f->withoutGlobalScope('institution')])])
            ->where('university_id', $institution->id)->where('is_active', true)->orderBy('name')->get();
    }

    public function academics(string $slug)
    {
        $institution = $this->institution($slug);
        $faculties = Faculty::withoutGlobalScope('institution')->where('university_id', $institution->id)->where('is_active', true)->orderBy('name')->get();
        $departments = Department::withoutGlobalScope('institution')->where('university_id', $institution->id)->where('is_active', true)->orderBy('name')->get();
        $programmes = $this->programmes($institution);
        $courses = Course::withoutGlobalScope('institution')->where('university_id', $institution->id)->where('status', 'active')->whereNull('archived_at')
            ->orderBy('code')->get(['id', 'department_id', 'programme_id', 'code', 'name', 'credits', 'year', 'semester', 'type']);

        return view('institutions.academics', [
            'institution' => $institution,
            'faculties' => $faculties,
            'byFaculty' => $departments->groupBy(fn ($d) => $d->faculty_id ?: 0),
            'departments' => $departments,
            'programmes' => $programmes->groupBy('department_id'),
            'courses' => $courses->groupBy('department_id'),
            'courseCount' => $courses->count(),
            'admissionsOpen' => $this->admissionsOpen($institution),
            'photo' => CampusPhotos::for($institution)->get(1) ?? CampusPhotos::one('lecture'),
        ]);
    }

    public function admissions(string $slug)
    {
        $institution = $this->institution($slug);
        $programmes = $this->programmes($institution);
        $dates = CalendarEntry::withoutGlobalScope('institution')->where('university_id', $institution->id)->where('is_public', true)
            ->whereIn('category', ['registration', 'deadline', 'academic', 'examination'])->whereDate('starts_on', '>=', now()->subDays(7))->orderBy('starts_on')->limit(8)->get();

        return view('institutions.admissions', [
            'institution' => $institution,
            'admissionsOpen' => $this->admissionsOpen($institution),
            'open' => $programmes->where('admissions_open', true)->values(),
            'programmeCount' => $programmes->count(),
            'dates' => $dates,
            'photo' => CampusPhotos::one('graduation'),
        ]);
    }

    public function news(string $slug)
    {
        $institution = $this->institution($slug);

        return view('institutions.news', [
            'institution' => $institution,
            'posts' => $this->posts($institution, 'news')->paginate(9),
            'announcements' => $this->publicAnnouncements($institution)->limit(10)->get(),
        ]);
    }

    public function post(string $slug, string $post)
    {
        $institution = $this->institution($slug);
        $item = $this->posts($institution)->where('slug', $post)->firstOrFail();

        return view('institutions.post', [
            'institution' => $institution,
            'post' => $item,
            'more' => $this->posts($institution, $item->type)->whereKeyNot($item->id)->limit(3)->get(),
        ]);
    }

    public function events(string $slug)
    {
        $institution = $this->institution($slug);

        return view('institutions.events', [
            'institution' => $institution,
            'upcoming' => $this->publicEvents($institution)->upcoming()->orderBy('starts_at')->get(),
            'past' => $this->publicEvents($institution)->where('starts_at', '<', now())->latest('starts_at')->limit(6)->get(),
        ]);
    }

    public function campusLife(string $slug)
    {
        $institution = $this->institution($slug);

        return view('institutions.campus-life', [
            'institution' => $institution,
            'stories' => $this->posts($institution, 'campus_life')->limit(12)->get(),
            'photos' => CampusPhotos::for($institution, 6),
            'hostels' => \App\Models\Hostel::withoutGlobalScope('institution')->where('university_id', $institution->id)->count(),
            'libraryTitles' => \App\Models\LibraryBook::withoutGlobalScope('institution')->where('university_id', $institution->id)->count(),
        ]);
    }

    public function gallery(string $slug)
    {
        $institution = $this->institution($slug);

        return view('institutions.gallery', ['institution' => $institution, 'photos' => CampusPhotos::for($institution, 60)]);
    }

    public function contact(string $slug)
    {
        return view('institutions.contact', ['institution' => $this->institution($slug)]);
    }

    /** Data for the institution homepage. */
    public static function homeData(University $institution): array
    {
        $self = new static;
        $programmes = $self->programmes($institution);

        return [
            'photos' => CampusPhotos::for($institution, 6),
            'posts' => $self->posts($institution, 'news')->limit(3)->get(),
            'stories' => $self->posts($institution, 'campus_life')->limit(3)->get(),
            'programmes' => $programmes,
            'admissionsOpen' => $self->admissionsOpen($institution),
            'news' => $self->publicAnnouncements($institution)->limit(4)->get(),
        ];
    }
}
