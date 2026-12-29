<?php

namespace App\Http\Controllers\Admissions;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\ApplicationDocument;
use App\Models\Enrollment;
use App\Models\Programme;
use App\Services\Admissions\AdmissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdmissionsAdminController extends Controller
{
    use ActsForInstitution;

    public function dashboard()
    {
        $counts = AdmissionApplication::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admissions.dashboard', [
            'counts' => $counts,
            'recent' => AdmissionApplication::with('programme')->latest()->limit(8)->get(),
            'pendingRegistrations' => Enrollment::where('status', 'pending')->whereHas('course', fn ($q) => $q->where('university_id', $this->institutionId()))->count(),
            'institution' => $this->institution(),
        ]);
    }

    public function index(Request $request)
    {
        $applications = AdmissionApplication::with('programme')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('programme'), fn ($q) => $q->where('programme_id', $request->integer('programme')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('reference', 'like', '%' . $request->string('q') . '%')->orWhere('last_name', 'like', '%' . $request->string('q') . '%')->orWhere('email', 'like', '%' . $request->string('q') . '%')))
            ->latest()->paginate(30)->withQueryString();

        return view('admissions.index', ['applications' => $applications, 'programmes' => Programme::orderBy('name')->get(), 'statuses' => AdmissionApplication::STATUSES]);
    }

    public function show(AdmissionApplication $application)
    {
        return view('admissions.show', ['application' => $application->load(['programme', 'documents', 'statusChanges.changer', 'student']), 'statuses' => AdmissionApplication::STATUSES]);
    }

    public function transition(Request $request, AdmissionApplication $application, AdmissionService $service)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['under_review', 'admitted', 'rejected', 'withdrawn'])], 'note' => 'nullable|string|max:1000']);
        $service->transition($application, $data['status'], auth()->user(), $data['note'] ?? null);

        return $this->success('Application moved to ' . AdmissionApplication::STATUSES[$data['status']] . '.');
    }

    public function enrol(AdmissionApplication $application, AdmissionService $service)
    {
        $student = $service->enrol($application, auth()->user());

        return $this->success("Student record {$student->student_id} created. A password set-up link was sent to the applicant's email (or written to the mail log when email is not configured).");
    }

    public function document(AdmissionApplication $application, ApplicationDocument $document)
    {
        abort_unless($document->admission_application_id === $application->id && Storage::disk('local')->exists($document->path), 404);
        $this->logActivity('admissions.document_viewed', "Viewed {$document->label} for {$application->reference}", ApplicationDocument::class, $document->id);

        return Storage::disk('local')->download($document->path, $document->original_name);
    }
}
