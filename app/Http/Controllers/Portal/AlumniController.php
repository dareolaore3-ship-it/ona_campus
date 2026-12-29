<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\InstitutionPublicController;
use App\Models\AlumniProfile;
use Illuminate\Http\Request;

class AlumniController extends Controller
{
    /** Public directory: ONLY profiles whose owners opted in, and only the fields they chose to share. */
    public function directory(Request $request, string $slug)
    {
        $institution = InstitutionPublicController::publicInstitution($slug);
        $profiles = AlumniProfile::withoutGlobalScope('institution')->with('user:id,name')
            ->where('university_id', $institution->id)->listed()
            ->when($request->filled('year'), fn ($q) => $q->where('graduation_year', $request->integer('year')))
            ->orderByDesc('graduation_year')->paginate(24)->withQueryString();

        return view('institutions.alumni', compact('institution', 'profiles'));
    }

    public function edit()
    {
        $user = auth()->user();
        abort_unless($this->eligible(), 403, 'The alumni profile is for graduates of your institution.');
        $profile = AlumniProfile::firstOrNew(['university_id' => $user->university_id, 'user_id' => $user->id], [
            'student_id' => $user->student?->id,
            'programme_name' => $user->student?->programme?->name ?? $user->student?->department?->name,
        ]);

        return view('portal.alumni-profile', compact('profile'));
    }

    public function update(Request $request)
    {
        abort_unless($this->eligible(), 403);
        $user = auth()->user();
        $data = $request->validate([
            'graduation_year' => 'nullable|integer|min:1950|max:' . (now()->year + 1),
            'programme_name' => 'nullable|string|max:255',
            'current_role' => 'nullable|string|max:255',
            'organisation' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:120',
            'bio' => 'nullable|string|max:1000',
        ]);
        $consent = $request->boolean('directory_consent');
        $profile = AlumniProfile::updateOrCreate(
            ['university_id' => $user->university_id, 'user_id' => $user->id],
            $data + ['student_id' => $user->student?->id, 'directory_consent' => $consent, 'consented_at' => $consent ? now() : null]
        );

        return back()->with('success', $consent ? 'Alumni profile saved and listed in the public directory.' : 'Alumni profile saved. It is not listed publicly.');
    }

    public function destroy()
    {
        AlumniProfile::where('user_id', auth()->id())->delete();

        return redirect()->route('dashboard')->with('success', 'Your alumni profile was deleted.');
    }

    private function eligible(): bool
    {
        $user = auth()->user();

        return $user->university_id && $user->isStudent() && $user->student?->enrollment_status === 'graduated';
    }
}
