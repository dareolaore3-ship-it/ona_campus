<?php

namespace App\Services;

use App\Models\ParentModel;
use App\Models\Result;
use App\Models\Student;
use Illuminate\Auth\Access\AuthorizationException;

final class ParentAcademicReportService
{
    public function buildReport(ParentModel $parent, Student $student, string $academicYear, string $semester): array
    {
        $approvedStudent = $parent->students()->whereKey($student->getKey())->with(['user', 'department'])->first();
        if (! $approvedStudent) {
            throw new AuthorizationException('You do not have access to this student\'s records.');
        }

        $enrollments = $approvedStudent->enrollments()
            ->where('academic_year', $academicYear)->where('semester', $semester)
            ->with('course')->orderBy('id')->get();

        $results = Result::query()->where('student_id', $approvedStudent->id)
            ->where('academic_year', $academicYear)->where('semester', $semester)
            ->where('status', 'published')->with('course')->orderBy('id')->get();

        $allPublished = Result::query()->where('student_id', $approvedStudent->id)
            ->where('status', 'published')->where(function ($query) use ($academicYear, $semester) {
                $query->where('academic_year', '<', $academicYear)
                    ->orWhere(function ($q) use ($academicYear, $semester) {
                        $q->where('academic_year', $academicYear)->where('semester', '<=', $semester);
                    });
            })->get();

        $semesterMetrics = $this->metrics($results);
        $overallMetrics = $this->metrics($allPublished);
        // Single fee ledger: invoices for the period (session-wide invoices count for every semester).
        $ledger = app(\App\Services\Finance\FeeLedger::class);
        $payments = $ledger->invoicesFor([$approvedStudent->id])->withoutGlobalScope('institution')
            ->where('academic_year', $academicYear)
            ->where(fn ($q) => $q->where('semester', $semester)->orWhereNull('semester'))
            ->with('items')->latest()->get();
        $paymentSummary = $ledger->summarize($payments);
        $paymentStatus = $payments->isEmpty() ? 'No payment record' : ($paymentSummary['total_balance'] <= 0 ? 'Cleared' : 'Outstanding');

        return [
            'parent' => ['name' => $parent->user->name, 'email' => $parent->user->email],
            'institution' => ['name' => $approvedStudent->university?->name ?? brand_name(), 'code' => $approvedStudent->university?->code, 'currency' => strtoupper($approvedStudent->university?->setting('currency') ?? 'NGN')],
            'student' => ['name' => $approvedStudent->user->name, 'student_id' => $approvedStudent->student_id, 'department' => $approvedStudent->department?->name, 'year' => $approvedStudent->year],
            'academic_period' => ['academic_year' => $academicYear, 'semester' => $semester],
            'registration' => [
                'courses' => $enrollments->map(fn ($e) => ['code' => $e->course?->code, 'name' => $e->course?->name, 'credit_units' => $e->course?->credits, 'status' => $e->status])->values()->all(),
                'total_registered_credits' => $enrollments->sum(fn ($e) => (int) ($e->course?->credits ?? 0)),
                'status' => $enrollments->contains(fn ($e) => $e->status === 'enrolled') ? 'Registered' : 'No enrolled courses',
            ],
            'results' => $results->map(fn ($r) => ['code' => $r->course?->code, 'name' => $r->course?->name, 'credit_units' => $r->credit_hours, 'score' => $r->total_score, 'grade' => $r->grade, 'grade_point' => $r->grade_points, 'status' => $r->status])->values()->all(),
            'performance' => ['semester_gpa' => $semesterMetrics['gpa'], 'cgpa' => $overallMetrics['gpa'], 'attempted_credits' => $semesterMetrics['attempted_credits'], 'earned_credits' => $semesterMetrics['earned_credits'], 'passed_courses' => $semesterMetrics['passed_courses'], 'failed_courses' => $semesterMetrics['failed_courses']],
            'payment' => ['records' => $payments->values()->all(), 'total_amount_due' => $paymentSummary['total_due'], 'total_amount_paid' => $paymentSummary['total_paid'], 'outstanding_balance' => $paymentSummary['total_balance'], 'status' => $paymentStatus, 'fees_cleared' => ! $payments->isEmpty() && $paymentSummary['total_balance'] <= 0],
            'summary' => ['registered_courses' => $enrollments->count(), 'published_results' => $results->count(), 'total_registered_credits' => $enrollments->sum(fn ($e) => (int) ($e->course?->credits ?? 0)), 'attempted_credits' => $semesterMetrics['attempted_credits'], 'earned_credits' => $semesterMetrics['earned_credits'], 'passed_courses' => $semesterMetrics['passed_courses'], 'failed_courses' => $semesterMetrics['failed_courses'], 'semester_gpa' => $semesterMetrics['gpa'], 'cgpa' => $overallMetrics['gpa'], 'payment_status' => $paymentStatus, 'outstanding_balance' => $paymentSummary['total_balance'], 'registration_status' => $enrollments->contains(fn ($e) => $e->status === 'enrolled') ? 'Registered' : 'No enrolled courses'],
        ];
    }

    private function metrics($results): array
    {
        $attempted = $results->sum(fn ($r) => (int) $r->credit_hours);
        $passed = $results->filter(fn ($r) => $r->isPassing());
        return ['gpa' => $attempted ? round($results->sum(fn ($r) => (float) $r->grade_points * (int) $r->credit_hours) / $attempted, 2) : null, 'attempted_credits' => $attempted, 'earned_credits' => $passed->sum(fn ($r) => (int) $r->credit_hours), 'passed_courses' => $passed->count(), 'failed_courses' => $results->count() - $passed->count()];
    }
}
