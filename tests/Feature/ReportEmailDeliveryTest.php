<?php

namespace Tests\Feature;

use App\Mail\ParentAcademicReportMail;
use App\Mail\StudentStatementMail;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\ParentChildLink;
use App\Models\ParentModel;
use App\Models\ReportDelivery;
use App\Models\Result;
use App\Models\Role;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

/** Real email delivery of the parent academic report and the student statement of result. */
class ReportEmailDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private University $university;

    private function context(): array
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->university = University::create(['name' => 'Mail Test University', 'code' => 'MAIL-TEST', 'status' => 'active']);
        $department = Department::create(['university_id' => $this->university->id, 'name' => 'Mail Testing', 'code' => 'MT']);
        $parent = $this->makeParent($this->university, 'mail.parent@example.test');
        $student = $this->makeStudent($this->university, $department, 'mail.student@example.test', 'STU-MAIL-001');
        ParentChildLink::create(['parent_id' => $parent->id, 'student_id' => $student->id, 'status' => 'approved', 'requested_at' => now(), 'approved_at' => now(), 'verified_at' => now()]);
        $year = now()->year . '-' . (now()->year + 1);
        foreach (range(1, 2) as $n) {
            $course = Course::create(['university_id' => $this->university->id, 'department_id' => $department->id, 'code' => "MLT {$n}01", 'name' => "Mail Course {$n}", 'credits' => 3, 'year' => '1', 'semester' => '1', 'academic_year' => $year, 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active']);
            Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => '1', 'academic_year' => $year, 'status' => 'enrolled', 'enrollment_date' => now()]);
            Result::create(['student_id' => $student->id, 'course_id' => $course->id, 'semester' => '1', 'academic_year' => $year, 'total_score' => 75, 'grade' => 'A', 'credit_hours' => 3, 'grade_points' => 4, 'status' => 'published', 'published_at' => now()]);
        }

        return [$parent->fresh(), $student->fresh(), $year, $department];
    }

    private function makeParent(University $university, string $email): ParentModel
    {
        $user = User::create(['role_id' => Role::where('slug', Role::PARENT)->value('id'), 'university_id' => $university->id, 'name' => 'Parent ' . $email, 'email' => $email, 'password' => 'password', 'is_active' => true]);

        return ParentModel::create(['user_id' => $user->id, 'parent_id' => 'PAR-' . $user->id]);
    }

    private function makeStudent(University $university, Department $department, string $email, string $number): Student
    {
        $user = User::create(['role_id' => Role::where('slug', Role::STUDENT)->value('id'), 'university_id' => $university->id, 'name' => 'Student ' . $number, 'email' => $email, 'password' => 'password', 'is_active' => true]);

        return Student::create(['user_id' => $user->id, 'university_id' => $university->id, 'department_id' => $department->id, 'student_id' => $number, 'year' => '1', 'semester' => '1', 'enrollment_status' => 'active']);
    }

    /** A real SMTP configuration (the transport itself is faked or mocked in each test). */
    private function configureSmtp(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.mail-provider.test',
            'mail.mailers.smtp.username' => 'mailer-user',
            'mail.mailers.smtp.password' => 'not-a-real-password',
            'mail.from.address' => 'noreply@ona.test',
        ]);
    }

    private function sendParent(ParentModel $parent, Student $student, string $year)
    {
        return $this->actingAs($parent->user)->from(route('parent.academic-report'))
            ->post(route('parent.academic-report.send'), ['student_id' => $student->id, 'academic_year' => $year, 'semester' => '1']);
    }

    private function pdfOf(array $attachments): string
    {
        return $attachments[0]->attachWith(fn ($path) => file_get_contents($path), fn ($data) => $data());
    }

    public function test_verified_parent_report_is_emailed_with_pdf_to_the_parent(): void
    {
        [$parent, $student, $year] = $this->context();
        $this->configureSmtp();
        Mail::fake();

        $this->sendParent($parent, $student, $year)->assertRedirect()
            ->assertSessionHas('success', 'The report was emailed to mail.parent@example.test with the PDF attached.')
            ->assertSessionMissing('report_download_url');

        Mail::assertSent(ParentAcademicReportMail::class, function (ParentAcademicReportMail $mail) use ($student) {
            $attachments = $mail->attachments();

            return $mail->hasTo('mail.parent@example.test') && count($mail->to) === 1
                && $mail->student->is($student)
                && count($attachments) === 1 && $attachments[0]->mime === 'application/pdf'
                && str_ends_with($attachments[0]->as, '.pdf')
                && str_starts_with($this->pdfOf($attachments), '%PDF-');
        });
        $this->assertDatabaseHas('report_deliveries', ['report' => 'parent_academic_report', 'recipient' => 'mail.parent@example.test', 'student_id' => $student->id, 'status' => ReportDelivery::SENT, 'university_id' => $this->university->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'parent_academic_report_email.sent', 'entity_id' => $student->id]);
    }

    public function test_student_statement_is_emailed_with_pdf_to_the_students_own_address(): void
    {
        [, $student] = $this->context();
        $this->configureSmtp();
        Mail::fake();

        $this->actingAs($student->user)->from(route('student.transcript'))->post(route('student.transcript.email'))
            ->assertRedirect(route('student.transcript'))
            ->assertSessionHas('success', 'The report was emailed to mail.student@example.test with the PDF attached.');

        Mail::assertSent(StudentStatementMail::class, function (StudentStatementMail $mail) use ($student) {
            $attachments = $mail->attachments();

            return $mail->hasTo('mail.student@example.test') && count($mail->to) === 1
                && $mail->data['student']->is($student)
                && count($attachments) === 1 && $attachments[0]->mime === 'application/pdf'
                && $attachments[0]->as === 'statement-of-result-STU-MAIL-001.pdf'
                && str_starts_with($this->pdfOf($attachments), '%PDF-');
        });
        $this->assertDatabaseHas('report_deliveries', ['report' => 'student_statement', 'recipient' => 'mail.student@example.test', 'student_id' => $student->id, 'status' => ReportDelivery::SENT]);
    }

    public static function unconfiguredMailers(): array
    {
        return [
            'log mailer' => [['mail.default' => 'log']],
            'array mailer' => [['mail.default' => 'array']],
            'smtp without host' => [['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '', 'mail.from.address' => 'noreply@ona.test']],
            'remote smtp without credentials' => [['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.mail-provider.test', 'mail.mailers.smtp.username' => null, 'mail.from.address' => 'noreply@ona.test']],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('unconfiguredMailers')]
    public function test_unconfigured_mailer_gives_a_friendly_message_and_offers_the_pdf(array $config): void
    {
        [$parent, $student, $year] = $this->context();
        config($config);
        Mail::fake();

        $this->sendParent($parent, $student, $year)->assertRedirect()
            ->assertSessionHas('info', 'Email is not set up on this server yet, so nothing was sent. You can download the PDF instead.')
            ->assertSessionHas('report_download_url');
        Mail::assertNothingSent();
        $this->assertDatabaseHas('report_deliveries', ['report' => 'parent_academic_report', 'status' => ReportDelivery::NOT_CONFIGURED]);

        $this->actingAs($student->user)->from(route('student.transcript'))->post(route('student.transcript.email'))
            ->assertRedirect()->assertSessionHas('info')->assertSessionHas('report_download_url', route('student.transcript.pdf'));
        $this->assertDatabaseHas('report_deliveries', ['report' => 'student_statement', 'status' => ReportDelivery::NOT_CONFIGURED]);
        Mail::assertNothingSent();
    }

    public function test_offered_parent_pdf_download_works(): void
    {
        [$parent, $student, $year] = $this->context();
        $response = $this->actingAs($parent->user)->get(route('parent.academic-report.pdf', ['student_id' => $student->id, 'academic_year' => $year, 'semester' => '1']));
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->streamedContent());
    }

    public function test_transport_failure_is_logged_recorded_as_failed_and_does_not_500(): void
    {
        [$parent, $student, $year] = $this->context();
        $this->configureSmtp();
        Mail::shouldReceive('to')->andThrow(new TransportException('Connection to smtp.mail-provider.test:587 refused'));
        Log::spy();

        $this->sendParent($parent, $student, $year)->assertRedirect()
            ->assertSessionHas('error', "We couldn't send the email just now. The problem has been logged for your administrator; you can download the PDF instead.")
            ->assertSessionHas('report_download_url');
        $delivery = ReportDelivery::where('report', 'parent_academic_report')->sole();
        $this->assertSame(ReportDelivery::FAILED, $delivery->status);
        $this->assertStringContainsString('TransportException', $delivery->error);

        $this->actingAs($student->user)->from(route('student.transcript'))->post(route('student.transcript.email'))
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame(ReportDelivery::FAILED, ReportDelivery::where('report', 'student_statement')->sole()->status);

        Log::shouldHaveReceived('error')->with('Report email failed to send.', \Mockery::on(fn ($ctx) => $ctx['exception'] === TransportException::class))->twice();
    }

    public function test_unverified_parent_link_cannot_email_or_download_the_report(): void
    {
        [$parent, $student, $year] = $this->context();
        $this->configureSmtp();
        Mail::fake();
        ParentChildLink::where(['parent_id' => $parent->id, 'student_id' => $student->id])->update(['verified_at' => null]);

        $this->sendParent($parent, $student, $year)->assertForbidden();
        $this->actingAs($parent->user)->get(route('parent.academic-report.pdf', ['student_id' => $student->id, 'academic_year' => $year, 'semester' => '1']))->assertForbidden();
        Mail::assertNothingSent();
        $this->assertDatabaseCount('report_deliveries', 0);
    }

    public function test_another_parent_cannot_email_or_download_someone_elses_child_report(): void
    {
        [, $student, $year] = $this->context();
        $this->configureSmtp();
        Mail::fake();
        $other = $this->makeParent($this->university, 'other.parent@example.test');

        $this->sendParent($other, $student, $year)->assertForbidden();
        $this->actingAs($other->user)->get(route('parent.academic-report.pdf', ['student_id' => $student->id, 'academic_year' => $year, 'semester' => '1']))->assertForbidden();
        Mail::assertNothingSent();
        $this->assertDatabaseCount('report_deliveries', 0);
    }

    public function test_parent_from_another_institution_cannot_email_the_report_even_with_a_link(): void
    {
        [, $student, $year] = $this->context();
        $this->configureSmtp();
        Mail::fake();
        $elsewhere = University::create(['name' => 'Elsewhere University', 'code' => 'ELSEWHERE', 'status' => 'active']);
        $foreign = $this->makeParent($elsewhere, 'foreign.parent@example.test');
        ParentChildLink::create(['parent_id' => $foreign->id, 'student_id' => $student->id, 'status' => 'approved', 'requested_at' => now(), 'approved_at' => now(), 'verified_at' => now()]);

        $this->sendParent($foreign, $student, $year)->assertForbidden();
        Mail::assertNothingSent();
        $this->assertDatabaseCount('report_deliveries', 0);
    }

    public function test_student_can_only_email_their_own_statement_and_other_roles_cannot_use_it(): void
    {
        [$parent, $student, $year, $department] = $this->context();
        $this->configureSmtp();
        Mail::fake();
        $other = $this->makeStudent($this->university, $department, 'other.student@example.test', 'STU-MAIL-002');

        // A student_id in the request is ignored: the statement is always the signed-in student's own.
        $this->actingAs($other->user)->from(route('student.transcript'))->post(route('student.transcript.email'), ['student_id' => $student->id])->assertRedirect();
        Mail::assertSent(StudentStatementMail::class, fn ($mail) => $mail->hasTo('other.student@example.test') && $mail->data['student']->is($other) && ! $mail->hasTo('mail.student@example.test'));
        Mail::assertSent(StudentStatementMail::class, 1);

        // A student cannot reach the parent report endpoints for anyone.
        $this->actingAs($other->user)->post(route('parent.academic-report.send'), ['student_id' => $student->id, 'academic_year' => $year, 'semester' => '1'])->assertForbidden();
        $this->actingAs($other->user)->get(route('parent.academic-report.pdf', ['student_id' => $student->id, 'academic_year' => $year, 'semester' => '1']))->assertForbidden();
        // A parent cannot use the student endpoint.
        $this->actingAs($parent->user)->post(route('student.transcript.email'))->assertForbidden();
        Mail::assertNotSent(ParentAcademicReportMail::class);
    }
}
