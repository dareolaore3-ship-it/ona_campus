<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\CalendarEntry;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Programme;
use App\Models\Venue;
use App\Services\Academic\AcademicCalendar;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicStructureController extends Controller
{
    use ActsForInstitution;

    public function index()
    {
        $institution = $this->institution();

        return view('academics.structure', [
            'institution' => $institution,
            'sessions' => AcademicSession::with('terms')->orderByDesc('code')->get(),
            'faculties' => Faculty::withCount('departments')->orderBy('name')->get(),
            'departments' => Department::with('faculty')->orderBy('name')->get(),
            'programmes' => Programme::with('department')->withCount('students')->orderBy('name')->get(),
            'calendar' => CalendarEntry::orderBy('starts_on')->get(),
            'venues' => Venue::orderBy('name')->get(),
            'currentTerm' => app(AcademicCalendar::class)->currentTerm($institution->id),
        ]);
    }

    public function storeSession(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:40',
            'code' => ['required', 'regex:/^\d{4}-\d{4}$/', Rule::unique('academic_sessions')->where('university_id', $this->institutionId())],
            'starts_on' => 'nullable|date',
            'ends_on' => 'nullable|date|after:starts_on',
            'terms' => 'required|integer|min:1|max:3',
        ]);
        [$a, $b] = array_map('intval', explode('-', $data['code']));
        if ($b !== $a + 1) {
            return back()->withErrors(['code' => 'The session code must span consecutive years, e.g. 2026-2027.'])->withInput();
        }
        $session = AcademicSession::create(['university_id' => $this->institutionId()] + collect($data)->except('terms')->all());
        $names = $this->institution()->isSchool() ? ['First Term', 'Second Term', 'Third Term'] : ['First Semester', 'Second Semester', 'Third Semester'];
        for ($i = 1; $i <= $data['terms']; $i++) {
            $session->terms()->create(['university_id' => $this->institutionId(), 'name' => $names[$i - 1], 'sequence' => $i]);
        }
        $this->logActivity('academics.session_created', "Session {$session->code} created", AcademicSession::class, $session->id);

        return $this->success("Session {$session->name} created with {$data['terms']} term(s).");
    }

    public function updateTerm(Request $request, AcademicTerm $term)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'starts_on' => 'nullable|date',
            'ends_on' => 'nullable|date|after_or_equal:starts_on',
        ]);
        $term->update($data);

        return $this->success('Term updated.');
    }

    public function makeCurrent(AcademicTerm $term, AcademicCalendar $calendar)
    {
        $calendar->makeCurrent($term->load('session'));
        $this->logActivity('academics.current_term', "Current term set to {$term->name} {$term->session->code}", AcademicTerm::class, $term->id);

        return $this->success("{$term->name} ({$term->session->name}) is now the current term.");
    }

    public function toggleRegistration(AcademicTerm $term)
    {
        $term->update(['registration_open' => ! $term->registration_open]);
        $this->logActivity('academics.registration_toggled', ($term->registration_open ? 'Opened' : 'Closed') . " registration for {$term->name}", AcademicTerm::class, $term->id);

        return $this->success('Course registration is now ' . ($term->registration_open ? 'open' : 'closed') . " for {$term->name}.");
    }

    public function storeFaculty(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('faculties')->where('university_id', $this->institutionId())],
            'code' => 'nullable|string|max:20',
            'description' => 'nullable|string|max:2000',
        ]);
        Faculty::create($data + ['university_id' => $this->institutionId()]);

        return $this->success($this->institution()->isSchool() ? 'Section created.' : 'Faculty created.');
    }

    public function assignFaculty(Request $request, Department $department)
    {
        $data = $request->validate(['faculty_id' => ['nullable', Rule::exists('faculties', 'id')->where('university_id', $this->institutionId())]]);
        $department->update($data);

        return $this->success('Department updated.');
    }

    public function storeProgramme(Request $request)
    {
        $id = $this->institutionId();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:20', Rule::unique('programmes')->where('university_id', $id)],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('university_id', $id)],
            'award' => 'nullable|string|max:60',
            'duration_years' => 'required|integer|min:1|max:8',
            'description' => 'nullable|string|max:3000',
            'admissions_open' => 'sometimes|boolean',
        ]);
        Programme::create($data + ['university_id' => $id, 'admissions_open' => $request->boolean('admissions_open')]);

        return $this->success('Programme created.');
    }

    public function updateProgramme(Request $request, Programme $programme)
    {
        $id = $this->institutionId();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('university_id', $id)],
            'award' => 'nullable|string|max:60',
            'duration_years' => 'required|integer|min:1|max:8',
            'description' => 'nullable|string|max:3000',
        ]);
        $programme->update($data + ['admissions_open' => $request->boolean('admissions_open'), 'is_active' => $request->boolean('is_active', true)]);

        return $this->success('Programme updated.');
    }

    public function storeCalendarEntry(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'category' => ['required', Rule::in(array_keys(CalendarEntry::CATEGORIES))],
            'starts_on' => 'required|date',
            'ends_on' => 'nullable|date|after_or_equal:starts_on',
            'is_public' => 'sometimes|boolean',
        ]);
        CalendarEntry::create($data + ['university_id' => $this->institutionId(), 'is_public' => $request->boolean('is_public'), 'academic_term_id' => app(AcademicCalendar::class)->currentTerm($this->institutionId())?->id]);

        return $this->success('Calendar entry added.');
    }

    public function destroyCalendarEntry(CalendarEntry $entry)
    {
        $entry->delete();

        return $this->success('Calendar entry removed.');
    }

    public function storeVenue(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('venues')->where('university_id', $this->institutionId())],
            'capacity' => 'nullable|integer|min:1|max:100000',
        ]);
        Venue::create($data + ['university_id' => $this->institutionId()]);

        return $this->success('Venue added.');
    }

    public function settings()
    {
        return view('academics.settings', ['institution' => $this->institution()]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'min_credits_per_term' => 'required|integer|min:0|max:60',
            'max_credits_per_term' => 'required|integer|min:1|max:60|gte:min_credits_per_term',
            'attendance_threshold' => 'required|integer|min:0|max:100',
            'student_id_prefix' => 'nullable|string|max:12|regex:/^[A-Za-z0-9-]+$/',
            'currency' => 'required|string|size:3',
            'bank_payment_instructions' => 'nullable|string|max:2000',
        ]);
        $institution = $this->institution();
        $before = $institution->settings ?? [];
        $institution->putSettings($data + [
            'results_require_approval' => $request->boolean('results_require_approval'),
            'registration_requires_approval' => $request->boolean('registration_requires_approval'),
            'late_counts_as_present' => $request->boolean('late_counts_as_present'),
            'admissions_open' => $request->boolean('admissions_open'),
        ]);
        $this->logActivity('institution.settings_updated', 'Academic and operational settings updated', get_class($institution), $institution->id, $before, $institution->settings);

        return $this->success('Settings saved.');
    }
}
