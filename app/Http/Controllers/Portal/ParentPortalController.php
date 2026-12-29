<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\FeePayment;
use App\Models\Invoice;
use App\Models\ParentChildLink;
use App\Models\Student;
use App\Models\Timetable;
use App\Services\Finance\BillingService;
use Illuminate\Http\Request;

/**
 * Parent features beyond the original portal. Every query is limited to children
 * whose link the student approved (and has not revoked) at an institution that
 * allows parent access.
 */
class ParentPortalController extends Controller
{
    private function childIds(): array
    {
        $parent = auth()->user()->parent;
        abort_unless($parent, 403, 'Parent profile not found.');

        return ParentChildLink::where('parent_id', $parent->id)->where('status', 'approved')->whereNull('revoked_at')
            ->pluck('student_id')
            ->filter(fn ($id) => Student::withoutGlobalScope('institution')->with('university')->find($id)?->university?->allowsParentAccess())
            ->map(fn ($id) => (int) $id)->values()->all();
    }

    private function child(Student $student): Student
    {
        abort_unless(in_array($student->id, $this->childIds(), true), 403, 'You do not have approved access to this student.');

        return $student;
    }

    public function fees()
    {
        $ids = $this->childIds();
        $invoices = Invoice::withoutGlobalScope('institution')->with(['items', 'payments', 'student.user', 'student.university'])->whereIn('student_id', $ids)->latest()->get();

        return view('portal.fees', ['invoices' => $invoices, 'student' => null, 'institution' => null, 'submitRoute' => 'parent.fees.pay', 'receiptRoute' => 'parent.fees.receipt']);
    }

    public function submitPayment(Request $request, Invoice $invoice, BillingService $billing)
    {
        abort_unless(in_array((int) $invoice->student_id, $this->childIds(), true), 404);

        return StudentAcademicsController::storeSubmittedPayment($request, $invoice, $billing);
    }

    public function receipt(FeePayment $payment)
    {
        abort_unless($payment->status === 'verified' && in_array((int) $payment->invoice->student_id, $this->childIds(), true), 404);

        return StudentAcademicsController::receiptPdf($payment);
    }

    public function timetable(Student $student)
    {
        $student = $this->child($student);
        $courseIds = $student->enrollments()->where('status', 'enrolled')->pluck('course_id');
        $entries = Timetable::with(['course', 'lecturer.user'])->whereIn('course_id', $courseIds)->orderByRaw("CASE day WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 ELSE 6 END")->orderBy('start_time')->get();

        return view('portal.timetable', ['entries' => $entries, 'student' => $student->load('user'), 'title' => $student->user->name . '’s timetable']);
    }
}
