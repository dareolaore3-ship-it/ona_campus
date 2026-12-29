<?php

namespace App\Http\Controllers\Admissions;

use App\Http\Controllers\Controller;
use App\Http\Controllers\InstitutionPublicController;
use App\Models\AdmissionApplication;
use App\Models\Programme;
use App\Services\Admissions\AdmissionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

/**
 * Public admissions: apply, track an application by reference + email, and
 * download an admission letter through a signed, expiring link.
 */
class PublicAdmissionsController extends Controller
{
    private function openProgrammes(int $institutionId)
    {
        return Programme::withoutGlobalScope('institution')->where('university_id', $institutionId)->where('is_active', true)->where('admissions_open', true)->orderBy('name')->get();
    }

    public function programmes(string $slug)
    {
        $institution = InstitutionPublicController::publicInstitution($slug);
        $programmes = Programme::withoutGlobalScope('institution')->with(['department' => fn ($q) => $q->withoutGlobalScope('institution')->with(['faculty' => fn ($f) => $f->withoutGlobalScope('institution')])])
            ->where('university_id', $institution->id)->where('is_active', true)->orderBy('name')->get();

        return view('institutions.programmes', ['institution' => $institution, 'programmes' => $programmes, 'admissionsOpen' => (bool) $institution->setting('admissions_open')]);
    }

    public function create(string $slug)
    {
        $institution = InstitutionPublicController::publicInstitution($slug);

        return view('institutions.apply', [
            'institution' => $institution,
            'programmes' => $this->openProgrammes($institution->id),
            'open' => (bool) $institution->setting('admissions_open'),
        ]);
    }

    public function store(Request $request, string $slug, AdmissionService $service)
    {
        $institution = InstitutionPublicController::publicInstitution($slug);
        abort_unless($institution->setting('admissions_open'), 403, 'Admissions are closed.');
        $programmeIds = $this->openProgrammes($institution->id)->pluck('id')->all();
        $data = $request->validate([
            'programme_id' => ['required', Rule::in($programmeIds)],
            'first_name' => 'required|string|max:80',
            'last_name' => 'required|string|max:80',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:30',
            'date_of_birth' => 'nullable|date|before:today',
            'previous_school' => 'nullable|string|max:255',
            'statement' => 'nullable|string|max:3000',
            'guardian_name' => 'nullable|string|max:255',
            'guardian_phone' => 'nullable|string|max:30',
            'documents' => 'nullable|array|max:4',
            'documents.*' => 'file|mimes:' . AdmissionService::DOCUMENT_MIMES . '|max:' . AdmissionService::DOCUMENT_MAX_KB,
            'document_labels' => 'nullable|array',
            'document_labels.*' => 'nullable|string|max:80',
            'consent' => 'accepted',
            'website' => 'prohibited',
        ]);
        $duplicate = AdmissionApplication::withoutGlobalScope('institution')->where('university_id', $institution->id)->where('email', $data['email'])
            ->where('programme_id', $data['programme_id'])->whereIn('status', ['submitted', 'under_review'])->first();
        if ($duplicate) {
            return back()->withErrors(['email' => 'An application with this email for this programme is already being processed. Track it with your reference number.'])->withInput();
        }
        $documents = [];
        foreach ($request->file('documents', []) as $i => $file) {
            $documents[] = ['label' => $data['document_labels'][$i] ?? 'Supporting document', 'file' => $file];
        }
        $application = $service->submit($institution, collect($data)->except(['documents', 'document_labels', 'consent', 'website'])->all() + ['academic_year' => app(\App\Services\Academic\AcademicCalendar::class)->currentAcademicYear($institution->id)], $documents);

        return redirect()->route('admissions.track', ['reference' => $application->reference])->with('success', "Application received. Your reference number is {$application->reference}. Keep it to track your application.");
    }

    public function trackForm(Request $request)
    {
        return view('institutions.track', ['reference' => $request->query('reference'), 'application' => null]);
    }

    public function track(Request $request)
    {
        $data = $request->validate(['reference' => 'required|string|max:30', 'email' => 'required|email']);
        $application = AdmissionApplication::withoutGlobalScope('institution')->with(['programme' => fn ($q) => $q->withoutGlobalScope('institution'), 'statusChanges'])
            ->where('reference', strtoupper(trim($data['reference'])))->first();
        // Same message whether the reference or the email is wrong, so references cannot be probed.
        if (! $application || strcasecmp($application->email, $data['email']) !== 0) {
            return back()->withErrors(['reference' => 'We could not find an application with that reference and email.'])->withInput();
        }
        $letterUrl = in_array($application->status, ['admitted', 'enrolled'], true)
            ? URL::temporarySignedRoute('admissions.letter', now()->addMinutes(30), ['application' => $application->id])
            : null;

        return view('institutions.track', ['reference' => $application->reference, 'application' => $application, 'institution' => $application->institution()->first(), 'letterUrl' => $letterUrl]);
    }

    public function letter(Request $request, int $application)
    {
        $application = AdmissionApplication::withoutGlobalScope('institution')->with(['programme' => fn ($q) => $q->withoutGlobalScope('institution')])->findOrFail($application);
        abort_unless(in_array($application->status, ['admitted', 'enrolled'], true), 404);
        $institution = $application->institution()->first();

        return Pdf::loadView('admissions.letter-pdf', compact('application', 'institution'))->download("admission-letter-{$application->reference}.pdf");
    }
}
