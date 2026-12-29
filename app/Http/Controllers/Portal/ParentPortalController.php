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

        return ParentChildLink::where('parent_id', $parent->id)->active()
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

    public function timetable(Student $student, \App\Services\Academic\PersonalTimetable $timetable)
    {
        $student = $this->child($student);

        return view('portal.timetable', $timetable->forStudent($student) + ['student' => $student->load('user'), 'title' => $student->user->name . '’s timetable']);
    }
}
