<?php

namespace Tests\Feature;

use App\Models\ParentChildLink;
use App\Models\ParentModel;
use App\Models\Invoice;
use App\Models\Result;
use App\Models\Student;
use App\Models\User;
use App\Models\Role;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\University;
use App\Services\ParentAcademicReportService;
use App\Mail\ParentAcademicReportMail;
use App\Services\ParentAcademicReportPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\TestCase;

class ParentAcademicReportTest extends TestCase
{
    use RefreshDatabase;

    private function context(): array
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $university = University::create(['name' => 'Report Test University', 'code' => 'REPORT-TEST', 'status' => 'active']);
        $department = Department::create(['university_id' => $university->id, 'name' => 'Report Testing', 'code' => 'RT']);
        $parentUser = User::create(['role_id' => Role::where('slug', Role::PARENT)->value('id'), 'university_id' => $university->id, 'name' => 'Report Parent', 'email' => 'report.parent@example.test', 'password' => 'password', 'is_active' => true]);
        $parent = ParentModel::create(['user_id' => $parentUser->id, 'parent_id' => 'PAR-REPORT-001']);
        $studentUser = User::create(['role_id' => Role::where('slug', Role::STUDENT)->value('id'), 'university_id' => $university->id, 'name' => 'Report Student', 'email' => 'report.student@example.test', 'password' => 'password', 'is_active' => true]);
        $student = Student::create(['user_id' => $studentUser->id, 'university_id' => $university->id, 'department_id' => $department->id, 'student_id' => 'STU-REPORT-001', 'year' => '1', 'semester' => '1', 'enrollment_status' => 'active']);
        ParentChildLink::create(['parent_id' => $parent->id, 'student_id' => $student->id, 'status' => 'approved', 'requested_at' => now(), 'approved_at' => now(), 'verified_at' => now()]);
        $year = now()->year . '-' . (now()->year + 1);
        foreach (range(1, 4) as $number) {
            $course = Course::create(['university_id' => $university->id, 'department_id' => $department->id, 'code' => "RPT {$number}01", 'name' => "Report Course {$number}", 'credits' => 3, 'year' => '1', 'semester' => '1', 'academic_year' => $year, 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active']);
            Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => '1', 'academic_year' => $year, 'status' => 'enrolled', 'enrollment_date' => now()]);
            Result::create(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => '1', 'academic_year' => $year, 'total_score' => 80, 'grade' => 'A', 'credit_hours' => 3, 'grade_points' => 4, 'status' => 'published', 'published_at' => now()]);
        }
        $this->recordFee(['student_id' => $student->id, 'parent_id' => $parent->id, 'transaction_id' => 'REPORT-TEST-PAYMENT', 'type' => 'tuition', 'amount' => 150, 'paid_amount' => 0, 'balance' => 150, 'status' => 'pending', 'academic_year' => $year, 'semester' => '1']);
        return [$parent->fresh(), $student->fresh(), now()->year . '-' . (now()->year + 1)];
    }

    public function test_report_contains_only_requested_published_period_data_and_uses_explicit_period_for_gpa(): void
    {
        [$parent, $student, $year] = $this->context();
        $report = app(ParentAcademicReportService::class)->buildReport($parent, $student, $year, '1');

        $this->assertSame($parent->user->email, $report['parent']['email']);
        $this->assertCount(4, $report['results']);
        $this->assertNotContains('DEMO-RES-C-DRAFT-001', collect($report['results'])->pluck('code')->all());
        $this->assertSame(4, $report['summary']['published_results']);
        $this->assertSame(12, $report['summary']['attempted_credits']);
        $this->assertSame($report['performance']['semester_gpa'], $report['summary']['semester_gpa']);
        $this->assertSame('Registered', $report['summary']['registration_status']);
        $this->assertSame('Outstanding', $report['summary']['payment_status']);

        $this->recordFee(['student_id' => $student->id, 'parent_id' => $parent->id, 'transaction_id' => 'OTHER-PERIOD', 'type' => 'tuition', 'amount' => 999, 'paid_amount' => 0, 'balance' => 999, 'status' => 'pending', 'academic_year' => '1900-1901', 'semester' => '2']);
        $report = app(ParentAcademicReportService::class)->buildReport($parent, $student, $year, '1');
        $this->assertSame(150.0, $report['payment']['outstanding_balance']);
    }

    public function test_report_rejects_unapproved_and_other_parents_students(): void
    {
        [$parent, $student, $year] = $this->context();
        ParentChildLink::where(['parent_id' => $parent->id, 'student_id' => $student->id])->update(['status' => 'pending']);
        $this->expectException(AuthorizationException::class);
        app(ParentAcademicReportService::class)->buildReport($parent, $student, $year, '1');
    }

    public function test_report_rejects_a_student_approved_to_a_different_parent(): void
    {
        [$parent, $student, $year] = $this->context();
        $otherParentUser = User::create(['role_id' => Role::where('slug', Role::PARENT)->value('id'), 'university_id' => $parent->user->university_id, 'name' => 'Other Parent', 'email' => 'other-parent@example.com', 'password' => 'password', 'is_active' => true]);
        $otherParent = ParentModel::create(['user_id' => $otherParentUser->id, 'parent_id' => 'PAR-OTHER-' . $otherParentUser->id]);
        ParentChildLink::where(['parent_id' => $parent->id, 'student_id' => $student->id])->delete();
        ParentChildLink::create(['parent_id' => $otherParent->id, 'student_id' => $student->id, 'status' => 'approved', 'requested_at' => now(), 'approved_at' => now(), 'verified_at' => now()]);
        $this->expectException(AuthorizationException::class);
        app(ParentAcademicReportService::class)->buildReport($parent, $student, $year, '1');
    }

    public function test_requested_period_excludes_other_session_and_semester_results(): void
    {
        [$parent, $student, $year] = $this->context();
        $course = Course::where('code', 'RPT 101')->where('university_id', $student->university_id)->firstOrFail();
        foreach ([['academic_year' => '1900-1901', 'semester' => '1', 'code' => 'OLD'], ['academic_year' => $year, 'semester' => '2', 'code' => 'OTHER-SEM']] as $extra) {
            Result::create(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => $extra['semester'], 'academic_year' => $extra['academic_year'], 'total_score' => 90, 'grade' => 'A', 'credit_hours' => 4, 'grade_points' => 4, 'status' => 'published', 'published_at' => now(), 'remarks' => $extra['code']]);
        }
        $report = app(ParentAcademicReportService::class)->buildReport($parent, $student, $year, '1');
        $this->assertCount(4, $report['results']);
    }

    public function test_report_gpa_is_driven_by_requested_period_not_students_current_semester(): void
    {
        [$parent, $student, $year] = $this->context();
        $student->update(['semester' => '3']);
        $report = app(ParentAcademicReportService::class)->buildReport($parent, $student, $year, '1');
        $this->assertNotNull($report['performance']['semester_gpa']);
        $this->assertSame('1', $report['academic_period']['semester']);
    }

    public function test_cgpa_uses_published_history_up_to_the_requested_period(): void
    {
        [$parent, $student, $year] = $this->context();
        $course = Course::where('code', 'RPT 101')->where('university_id', $student->university_id)->firstOrFail();
        Result::create(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => '1', 'academic_year' => '1900-1901', 'total_score' => 90, 'grade' => 'A', 'credit_hours' => 3, 'grade_points' => 1, 'status' => 'published', 'published_at' => now()]);
        $report = app(ParentAcademicReportService::class)->buildReport($parent, $student, $year, '1');
        $published = Result::where('student_id', $student->id)->where('status', 'published')->get();
        $expected = round($published->sum(fn ($result) => (float) $result->grade_points * (int) $result->credit_hours) / $published->sum('credit_hours'), 2);
        $this->assertSame($expected, $report['performance']['cgpa']);
    }

    public function test_preview_route_uses_approved_child_authorization(): void
    {
        [$parent, $student, $year] = $this->context();
        $this->actingAs($parent->user)->get(route('parent.academic-report', ['student_id' => $student->id, 'academic_year' => $year, 'semester' => '1']))
            ->assertOk()->assertSee($student->university->name)->assertSee('Academic Report')->assertSee($student->student_id);
    }

    public function test_no_payment_records_are_not_reported_as_cleared_and_registration_status_is_honest(): void
    {
        [$parent, $student, $year] = $this->context();
        Invoice::where('student_id', $student->id)->each(fn ($i) => $i->delete());
        \App\Models\Enrollment::where('student_id', $student->id)->update(['status' => 'dropped']);
        $report = app(ParentAcademicReportService::class)->buildReport($parent, $student, $year, '1');
        $this->assertSame('No payment record', $report['payment']['status']);
        $this->assertFalse($report['payment']['fees_cleared']);
        $this->assertSame('No enrolled courses', $report['registration']['status']);
    }

    public function test_parent_academic_report_mailable_renders_the_existing_report_data(): void
    {
        [$parent, $student, $year] = $this->context();
        $report = app(ParentAcademicReportService::class)->buildReport($parent, $student, $year, '1');
        $mail = new ParentAcademicReportMail($parent, $student, $year, '1', $report);
        $html = $mail->render();

        $this->assertStringContainsString($student->university->name, $html);
        $this->assertStringContainsString($report['student']['name'], $html);
        $this->assertStringContainsString($student->student_id, $html);
        $this->assertStringContainsString($year, $html);
        $this->assertStringContainsString('Semester GPA', $html);
        $this->assertStringContainsString((string) $report['performance']['semester_gpa'], $html);
        $this->assertStringContainsString($report['results'][0]['code'], $html);
        $this->assertStringNotContainsString('STU-2024-002', $html);
        $this->assertSame($student->university->code . ' Academic Report - ' . $report['student']['name'] . ' - ' . $year . ' - Semester 1', $mail->envelope()->subject);
    }

    public function test_report_pdf_is_generated_from_the_structured_report_data(): void
    {
        [$parent, $student, $year] = $this->context();
        $report = app(ParentAcademicReportService::class)->buildReport($parent, $student, $year, '1');
        $pdf = app(ParentAcademicReportPdfService::class)->generate($report);

        $this->assertNotEmpty($pdf);
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
    }

    public function test_parent_academic_report_mailable_has_a_safe_pdf_attachment(): void
    {
        [$parent, $student, $year] = $this->context();
        $report = app(ParentAcademicReportService::class)->buildReport($parent, $student, $year, '1');
        $mail = new ParentAcademicReportMail($parent, $student, $year, '1', $report);
        $attachments = $mail->attachments();

        $this->assertCount(1, $attachments);
        $this->assertSame('application/pdf', $attachments[0]->mime);
        $this->assertSame($student->university->code . '-Academic-Report-' . $student->student_id . '-' . $year . '-Semester-1.pdf', $attachments[0]->as);
        $pdf = $attachments[0]->attachWith(fn ($path) => null, fn ($data) => $data());
        $this->assertNotEmpty($pdf);
        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_send_report_runs_in_demo_mode_without_a_mail_transport(): void
    {
        [$parent, $student, $year] = $this->context();

        $this->actingAs($parent->user)
            ->post(route('parent.academic-report.send'), ['student_id' => $student->id, 'academic_year' => $year, 'semester' => '1'])
            ->assertSessionHas('success', 'Demo Mode: report prepared for report.parent@example.test; no email was sent.');
        $this->assertDatabaseHas('activity_logs', ['action' => 'simulated_parent_academic_report_email', 'entity_id' => $student->id]);
    }
}
