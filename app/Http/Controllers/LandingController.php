<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\University;
use Illuminate\Http\Request;

/**
 * Public marketing pages for the product. Every feature listed here maps to a
 * module that exists in this codebase; no testimonials, customer logos,
 * statistics or team members are shown because none are verified yet.
 */
class LandingController extends Controller
{
    public function index()
    {
        $features = $this->featureList();
        $institutions = University::active()->where('public_profile_enabled', true)->whereNotNull('slug')->orderBy('name')->limit(12)->get(['name', 'slug', 'type', 'city', 'state']);

        return view('landing.index', compact('features', 'institutions'));
    }

    public function about()
    {
        return view('landing.about');
    }

    public function features()
    {
        return view('landing.features', ["features" => $this->featureList(), "roles" => $this->roles()]);
    }

    public function contact()
    {
        return view('landing.contact');
    }

    public function sendContact(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:255',
            'organisation' => 'nullable|string|max:200',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:5000',
            'website' => 'prohibited', // honeypot
        ]);

        // Previously the form showed "thank you" and discarded the message.
        Enquiry::create($validated + [
            'ip_hash' => hash('sha256', (string) $request->ip() . config('app.key')),
        ]);

        return redirect()->route('contact')->with('success', 'Thank you. Your message has been received and will be answered by email.');
    }

    public function pricing()
    {
        return view('landing.pricing');
    }

    public function privacy()
    {
        return view('landing.privacy');
    }

    public function terms()
    {
        return view('landing.terms');
    }

    /** Modules that exist and are covered by automated tests. */
    private function featureList(): array
    {
        return [
            ['title' => 'Admissions', 'description' => 'Online applications with document upload, reference numbers, review, decisions, admission letters and one-click enrolment.', 'icon' => 'user-plus'],
            ['title' => 'Courses and registration', 'description' => 'Course catalogue with prerequisites, credit limits, compulsory and elective courses, optional approval and full registration history.', 'icon' => 'book-open'],
            ['title' => 'Attendance registers', 'description' => 'Lecturers mark a whole class at once. Percentages, low-attendance alerts and corrections that record who changed what and why.', 'icon' => 'clipboard-check'],
            ['title' => 'Results, GPA and CGPA', 'description' => 'CA and examination entry against your own grading policy, review and approval before publication, audited corrections and statements of result.', 'icon' => 'award'],
            ['title' => 'Fees with verified payments', 'description' => 'Fee structures, invoices, scholarships and receipts. A payment counts only after the bursary verifies it; no gateway fees.', 'icon' => 'wallet'],
            ['title' => 'Consent-based parent access', 'description' => 'Parents request access with a student ID. Nothing is shared until the student approves, and the student can withdraw it at any time.', 'icon' => 'heart-handshake'],
            ['title' => 'Timetables and calendar', 'description' => 'Class and examination timetables with clash detection for venues, lecturers and student cohorts, plus the academic calendar.', 'icon' => 'calendar-range'],
            ['title' => 'Notifications', 'description' => 'In-app alerts for admissions, registration, results, attendance, fees and announcements, with preferences and no duplicates.', 'icon' => 'bell'],
            ['title' => 'Alumni and community', 'description' => 'Opt-in alumni directory, institution-private discussion spaces, public events and announcements.', 'icon' => 'graduation-cap'],
        ];
    }

    private function roles(): array
    {
        return [
            ['name' => 'Institution administrators', 'does' => 'Set up departments, courses, staff and students; record fees; publish announcements and events; manage the public page and parent-access policy.'],
            ['name' => 'Lecturers and teachers', 'does' => 'See assigned courses, mark attendance, enter and publish results, and message students and parents connected to their courses.'],
            ['name' => 'Students', 'does' => 'Register for courses, view timetable, attendance, published results, GPA and fees, and decide which parents can see their records.'],
            ['name' => 'Parents and guardians', 'does' => 'Follow approved children’s attendance, results and fees, receive notices, and message lecturers.'],
            ['name' => 'Department and faculty officers', 'does' => 'Read-only views of the students, staff and courses in their own department or institution.'],
            ['name' => 'Community members', 'does' => 'Join institution discussions and see events addressed to alumni and the wider community.'],
        ];
    }
}
