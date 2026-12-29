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
        $institutions = University::active()->where('public_profile_enabled', true)->orderBy('name')->limit(12)->get(['name', 'slug', 'type', 'city', 'state']);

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
            ['title' => 'Students and courses', 'description' => 'Departments, courses, course registration with credit limits, timetables and lecturer allocation.', 'icon' => 'book'],
            ['title' => 'Attendance', 'description' => 'Lecturers mark attendance for their own courses; students and approved parents see a private summary.', 'icon' => 'check'],
            ['title' => 'Results and GPA', 'description' => 'Score entry, grading and publishing. Only published results are visible to students and parents.', 'icon' => 'chart'],
            ['title' => 'Fees', 'description' => 'Record fees and payments per student and show balances in naira to students and approved parents.', 'icon' => 'wallet'],
            ['title' => 'Consent-based parent access', 'description' => 'Parents request access with a student ID. Nothing is shared until the student approves, and the student can withdraw it at any time.', 'icon' => 'shield'],
            ['title' => 'Announcements and events', 'description' => 'Targeted notices for students, parents or staff, plus an events calendar with optional public listing.', 'icon' => 'megaphone'],
            ['title' => 'Community', 'description' => 'Discussion spaces private to each institution, with replies, reactions and moderation by the institution.', 'icon' => 'chat'],
            ['title' => 'Messaging', 'description' => 'Direct messages between parents, students and lecturers, limited to people with a legitimate relationship.', 'icon' => 'mail'],
            ['title' => 'Academic insights', 'description' => 'Rule-based flags for low attendance or falling grades. Runs on your own server: no paid AI service required.', 'icon' => 'spark'],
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
