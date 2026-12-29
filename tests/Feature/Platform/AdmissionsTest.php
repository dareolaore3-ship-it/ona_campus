<?php

namespace Tests\Feature\Platform;

use App\Models\AdmissionApplication;
use App\Models\Programme;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class AdmissionsTest extends TestCase
{
    use BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    private function openInstitution(): array
    {
        $a = $this->makeInstitution('AAA', ['public_profile_enabled' => true]);
        $a['institution']->putSettings(['admissions_open' => true, 'student_id_prefix' => 'AAA']);
        $programme = Programme::create(['university_id' => $a['institution']->id, 'department_id' => $a['department']->id, 'name' => 'Computer Science', 'code' => 'CSC', 'duration_years' => 4, 'admissions_open' => true]);

        return $a + ['programme' => $programme];
    }

    private function application(array $a, array $overrides = []): array
    {
        return array_merge([
            'programme_id' => $a['programme']->id, 'first_name' => 'Test', 'last_name' => 'Applicant', 'email' => 'applicant@example.test',
            'phone' => '08000000000', 'consent' => '1',
        ], $overrides);
    }

    public function test_applicant_applies_with_documents_and_tracks_progress(): void
    {
        Storage::fake('local');
        $a = $this->openInstitution();
        $this->get(route('institutions.apply', $a['institution']->slug))->assertOk()->assertSee('Computer Science');
        $this->post(route('institutions.apply.store', $a['institution']->slug), $this->application($a, [
            'documents' => [UploadedFile::fake()->create('result.pdf', 200, 'application/pdf')],
            'document_labels' => ["O'Level result"],
        ]))->assertRedirect();
        $app = AdmissionApplication::withoutGlobalScopes()->firstOrFail();
        $this->assertStringStartsWith('APP-AAA-', $app->reference);
        $this->assertSame('submitted', $app->status);
        $doc = $app->documents()->firstOrFail();
        Storage::disk('local')->assertExists($doc->path);
        $this->assertStringStartsWith("admissions/{$a['institution']->id}/", $doc->path);

        $this->post(route('admissions.track.lookup'), ['reference' => $app->reference, 'email' => 'wrong@example.test'])->assertSessionHasErrors('reference');
        $this->post(route('admissions.track.lookup'), ['reference' => strtolower($app->reference), 'email' => 'APPLICANT@example.test'])->assertOk()->assertSee('Submitted')->assertDontSee('Download admission letter');

        // Duplicate active application for the same programme is refused.
        $this->post(route('institutions.apply.store', $a['institution']->slug), $this->application($a))->assertSessionHasErrors('email');
    }

    public function test_applications_are_refused_when_closed_without_consent_or_with_bad_files(): void
    {
        $a = $this->openInstitution();
        $this->post(route('institutions.apply.store', $a['institution']->slug), $this->application($a, ['consent' => null]))->assertSessionHasErrors('consent');
        $this->post(route('institutions.apply.store', $a['institution']->slug), $this->application($a, ['documents' => [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')]]))->assertSessionHasErrors('documents.0');
        $a['institution']->putSettings(['admissions_open' => false]);
        $this->post(route('institutions.apply.store', $a['institution']->slug), $this->application($a))->assertForbidden();
        $this->assertDatabaseCount('admission_applications', 0);
    }

    public function test_registry_decides_admits_and_enrols_with_a_student_number(): void
    {
        NotificationFacade::fake();
        Storage::fake('local');
        $a = $this->openInstitution();
        $this->post(route('institutions.apply.store', $a['institution']->slug), $this->application($a));
        $app = AdmissionApplication::withoutGlobalScopes()->firstOrFail();
        $registrar = $this->makeUser(Role::REGISTRAR, $a['institution']);

        $this->actingAs($registrar)->get(route('registry.admissions'))->assertOk()->assertSee($app->reference);
        $this->post(route('registry.admissions.enrol', $app))->assertSessionHasErrors('status');
        $this->post(route('registry.admissions.status', $app), ['status' => 'admitted', 'note' => 'Meets requirements'])->assertSessionHas('success');
        $this->post(route('registry.admissions.status', $app), ['status' => 'rejected'])->assertSessionHasErrors('status');
        $this->post(route('registry.admissions.enrol', $app))->assertSessionHas('success');

        $app->refresh();
        $this->assertSame('enrolled', $app->status);
        $student = Student::withoutGlobalScopes()->findOrFail($app->student_id);
        $this->assertSame('AAA/' . now()->year . '/0001', $student->student_id);
        $this->assertSame($a['programme']->id, $student->programme_id);
        $this->assertTrue(User::where('email', 'applicant@example.test')->firstOrFail()->isStudent());
        $this->assertSame(['submitted', 'admitted', 'enrolled'], $app->statusChanges()->reorder('id')->pluck('to_status')->all());

        $signed = URL::temporarySignedRoute('admissions.letter', now()->addMinutes(5), ['application' => $app->id]);
        $this->get($signed)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('admissions.letter', ['application' => $app->id]))->assertForbidden();
    }

    public function test_applicant_is_emailed_on_each_decision_without_internal_notes(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        NotificationFacade::fake();
        Storage::fake('local');
        $a = $this->openInstitution();
        $this->post(route('institutions.apply.store', $a['institution']->slug), $this->application($a));
        $app = AdmissionApplication::withoutGlobalScopes()->firstOrFail();
        $registrar = $this->makeUser(Role::REGISTRAR, $a['institution']);

        $this->actingAs($registrar)->post(route('registry.admissions.status', $app), ['status' => 'under_review', 'note' => 'Internal: check WAEC'])->assertSessionHas('success');
        $this->post(route('registry.admissions.status', $app), ['status' => 'admitted'])->assertSessionHas('success');

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\ApplicationStatusChangedMail::class, 2);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\ApplicationStatusChangedMail::class, function ($mail) use ($app) {
            $html = $mail->render();

            return $mail->hasTo('applicant@example.test') && $mail->status === 'admitted'
                && str_contains($html, $app->reference) && str_contains($html, 'offered you admission')
                && ! str_contains($html, 'Internal: check WAEC');
        });
    }

    public function test_a_mail_failure_does_not_block_the_decision(): void
    {
        NotificationFacade::fake();
        Storage::fake('local');
        $a = $this->openInstitution();
        $this->post(route('institutions.apply.store', $a['institution']->slug), $this->application($a));
        $app = AdmissionApplication::withoutGlobalScopes()->firstOrFail();
        \Illuminate\Support\Facades\Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $this->actingAs($this->makeUser(Role::REGISTRAR, $a['institution']))
            ->post(route('registry.admissions.status', $app), ['status' => 'rejected'])->assertSessionHas('success');
        $this->assertSame('rejected', $app->fresh()->status);
    }

    public function test_application_documents_are_private_to_the_institutions_registry(): void
    {
        Storage::fake('local');
        $a = $this->openInstitution();
        $b = $this->makeInstitution('BBB');
        $this->post(route('institutions.apply.store', $a['institution']->slug), $this->application($a, ['documents' => [UploadedFile::fake()->create('cert.pdf', 50, 'application/pdf')]]));
        $app = AdmissionApplication::withoutGlobalScopes()->firstOrFail();
        $doc = $app->documents()->firstOrFail();

        $this->actingAs($b['admin'])->get(route('registry.admissions.show', $app))->assertNotFound();
        $this->actingAs($b['admin'])->get(route('registry.admissions.document', [$app, $doc]))->assertNotFound();
        $this->actingAs($a['lecturer']->user)->get(route('registry.admissions.document', [$app, $doc]))->assertForbidden();
        $this->actingAs($a['admin'])->get(route('registry.admissions.document', [$app, $doc]))->assertOk();
    }
}
