<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Enquiry;
use App\Models\Event;
use App\Models\University;
use Illuminate\Http\Request;

/**
 * An institution's public page: identity, contact details, public events and
 * an enquiry form. Only shown when the institution has switched it on, and
 * never exposes people or academic records.
 */
class InstitutionPublicController extends Controller
{
    public function show(string $slug)
    {
        $institution = $this->findPublic($slug);

        $events = Event::withoutInstitutionScope()
            ->where('university_id', $institution->id)
            ->where('is_public', true)
            ->published()
            ->upcoming()
            ->orderBy('starts_at')
            ->limit(6)
            ->get();

        $departments = $institution->departments()->withoutGlobalScope('institution')
            ->where('is_active', true)->orderBy('name')->get(['name', 'code', 'description']);

        return view('institutions.show', compact('institution', 'events', 'departments'));
    }

    public function enquire(Request $request, string $slug)
    {
        $institution = $this->findPublic($slug);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:5000',
            'website' => 'prohibited', // honeypot: real users never see this field
        ]);

        Enquiry::create([
            'university_id' => $institution->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'ip_hash' => hash('sha256', (string) $request->ip() . config('app.key')),
        ]);

        return back()->with('success', 'Thank you. Your enquiry has been sent to ' . $institution->name . '.');
    }

    private function findPublic(string $slug): University
    {
        return University::where('slug', $slug)
            ->where('status', 'active')
            ->where('public_profile_enabled', true)
            ->firstOrFail();
    }
}
