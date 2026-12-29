<?php

namespace App\Services\Admissions;

use App\Models\ActivityLog;
use App\Models\AdmissionApplication;
use App\Models\Role;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use App\Services\Notifications\Notifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdmissionService
{
    public const DOCUMENT_MIMES = 'pdf,jpg,jpeg,png';
    public const DOCUMENT_MAX_KB = 4096;

    public function __construct(private readonly Notifier $notifier)
    {
    }

    /** @param array<int, array{label: string, file: UploadedFile}> $documents */
    public function submit(University $institution, array $data, array $documents): AdmissionApplication
    {
        return DB::transaction(function () use ($institution, $data, $documents) {
            $application = AdmissionApplication::withoutGlobalScope('institution')->create($data + [
                'university_id' => $institution->id,
                'reference' => $this->reference($institution),
                'status' => 'submitted',
                'consent_at' => now(),
            ]);
            foreach ($documents as $doc) {
                /** @var UploadedFile $file */
                $file = $doc['file'];
                // Private disk: applicant documents are never publicly reachable.
                $path = $file->store("admissions/{$institution->id}/{$application->id}", 'local');
                $application->documents()->create([
                    'label' => $doc['label'],
                    'path' => $path,
                    'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
                    'mime' => $file->getMimeType() ?? 'application/octet-stream',
                    'size' => $file->getSize(),
                ]);
            }
            $application->statusChanges()->create(['from_status' => null, 'to_status' => 'submitted', 'note' => 'Application received']);

            return $application;
        });
    }

    public function transition(AdmissionApplication $application, string $to, User $by, ?string $note = null): void
    {
        if (! $application->canMoveTo($to)) {
            throw ValidationException::withMessages(['status' => "An application that is {$application->status} cannot be moved to {$to}."]);
        }
        $from = $application->status;
        DB::transaction(function () use ($application, $to, $by, $note, $from) {
            $application->update([
                'status' => $to,
                'reviewed_by' => $by->id,
                'decided_at' => in_array($to, ['admitted', 'rejected'], true) ? now() : $application->decided_at,
                'decision_note' => $note ?? $application->decision_note,
            ]);
            $application->statusChanges()->create(['from_status' => $from, 'to_status' => $to, 'changed_by' => $by->id, 'note' => $note]);
        });
        ActivityLog::log('admissions.status_changed', "Application {$application->reference}: {$from} → {$to}", ['entity_type' => AdmissionApplication::class, 'entity_id' => $application->id, 'severity' => 'warning']);

        $this->emailApplicant($application, $to);
    }

    /**
     * Email the applicant about a decision or review stage. Uses the app's mail
     * transport (log/SMTP); enrolment sends its own set-password email instead.
     */
    private function emailApplicant(AdmissionApplication $application, string $status): void
    {
        if (! in_array($status, ['under_review', 'admitted', 'rejected', 'withdrawn'], true) || blank($application->email)) {
            return;
        }
        try {
            $institution = University::findOrFail($application->university_id);
            Mail::to($application->email)->send(new \App\Mail\ApplicationStatusChangedMail($application->loadMissing('programme'), $institution, $status));
        } catch (\Throwable $e) {
            // A mail outage must never undo or block the registry's decision.
            report($e);
        }
    }

    /** Create the student account for an admitted applicant. */
    public function enrol(AdmissionApplication $application, User $by): Student
    {
        if ($application->status !== 'admitted') {
            throw ValidationException::withMessages(['status' => 'Only admitted applicants can be enrolled.']);
        }
        if (User::where('email', $application->email)->exists()) {
            throw ValidationException::withMessages(['email' => 'An account with this email already exists. Link it manually from Students.']);
        }

        $student = DB::transaction(function () use ($application, $by) {
            $institution = University::findOrFail($application->university_id);
            $user = User::create([
                'role_id' => Role::where('slug', Role::STUDENT)->value('id'),
                'university_id' => $institution->id,
                'department_id' => $application->programme?->department_id,
                'name' => $application->fullName(),
                'email' => $application->email,
                'phone' => $application->phone,
                'date_of_birth' => $application->date_of_birth,
                'password' => Str::password(32),
                'is_active' => true,
            ]);
            $student = Student::create([
                'user_id' => $user->id,
                'university_id' => $institution->id,
                'department_id' => $application->programme?->department_id,
                'programme_id' => $application->programme_id,
                'student_id' => $this->studentNumber($institution),
                'year' => '1',
                'semester' => '1',
                'enrollment_status' => 'active',
                'enrollment_date' => now(),
            ]);
            $application->update(['student_id' => $student->id]);
            $this->transition($application, 'enrolled', $by, 'Student record ' . $student->student_id . ' created');

            return $student;
        });

        // The new student sets their own password through the standard reset flow.
        // With MAIL_MAILER=log the link is written to the log instead of being emailed.
        try {
            Password::sendResetLink(['email' => $application->email]);
        } catch (\Throwable $e) {
            report($e);
        }

        return $student;
    }

    public function studentNumber(University $institution): string
    {
        $prefix = Str::upper($institution->setting('student_id_prefix') ?: ($institution->code ?: 'STU'));
        $year = now()->year;
        $n = Student::withoutGlobalScope('institution')->where('student_id', 'like', "{$prefix}/{$year}/%")->count() + 1;
        do {
            $number = sprintf('%s/%d/%04d', $prefix, $year, $n++);
        } while (Student::withoutGlobalScope('institution')->where('student_id', $number)->exists());

        return $number;
    }

    private function reference(University $institution): string
    {
        do {
            $ref = 'APP-' . Str::upper(Str::limit(preg_replace('/[^A-Za-z0-9]/', '', $institution->code ?: 'ONA'), 6, '')) . '-' . Str::upper(Str::random(6));
        } while (AdmissionApplication::withoutGlobalScope('institution')->where('reference', $ref)->exists());

        return $ref;
    }
}
