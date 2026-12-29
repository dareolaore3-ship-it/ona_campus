<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Services\Academic\CourseRegistrationService;
use Illuminate\Http\Request;

class RegistrationApprovalController extends Controller
{
    use ActsForInstitution;

    public function index()
    {
        $id = $this->institutionId();
        $pending = Enrollment::with(['student.user', 'course'])
            ->where('status', 'pending')
            ->whereHas('course', fn ($q) => $q->where('university_id', $id))
            ->orderBy('created_at')->paginate(50);

        return view('academics.registrations', compact('pending'));
    }

    public function approve(Enrollment $enrollment, CourseRegistrationService $service)
    {
        $this->assertInstitution($enrollment->course?->university_id);
        abort_unless($enrollment->status === 'pending', 422, 'This registration is not awaiting approval.');
        if ($service->awaitingHod($enrollment)) {
            return $this->error('This registration is waiting for the head of department to approve it first.');
        }
        $service->approve($enrollment, auth()->user());
        $this->logActivity('registration.approved', "Registration #{$enrollment->id} approved", Enrollment::class, $enrollment->id);

        return $this->success('Registration approved.');
    }

    public function reject(Request $request, Enrollment $enrollment, CourseRegistrationService $service)
    {
        $this->assertInstitution($enrollment->course?->university_id);
        abort_unless($enrollment->status === 'pending', 422, 'This registration is not awaiting approval.');
        $data = $request->validate(['note' => 'required|string|max:255']);
        $service->reject($enrollment, auth()->user(), $data['note']);
        $this->logActivity('registration.rejected', "Registration #{$enrollment->id} rejected: {$data['note']}", Enrollment::class, $enrollment->id);

        return $this->success('Registration declined and the student was told why.');
    }
}
