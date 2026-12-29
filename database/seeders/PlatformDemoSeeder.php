<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\CalendarEntry;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\FeeCategory;
use App\Models\FeeStructure;
use App\Models\Programme;
use App\Models\Role;
use App\Models\University;
use App\Models\User;
use App\Models\Venue;
use App\Services\Academic\AcademicCalendar;
use Illuminate\Database\Seeder;

/**
 * Synthetic configuration for the demo institution so every new module can be
 * explored straight after `php artisan migrate --seed`: a current session and
 * term with registration open, a faculty and programmes,
 * fee structures, venues, calendar dates, and registrar/bursar demo accounts.
 * Contains no real people. Refuses to run in production.
 */
class PlatformDemoSeeder extends Seeder
{
    use Concerns\RefusesProduction;

    public function run(): void
    {
        $this->refuseInProduction();

        $institution = University::where('code', 'DEMO-UNI')->first();
        if (! $institution) {
            return;
        }
        // DatabaseSeeder runs WithoutModelEvents, which skips the slug the model normally generates.
        if (blank($institution->slug)) {
            $institution->slug = \Illuminate\Support\Str::slug($institution->code ?: $institution->name);
        }
        $institution->update(['public_profile_enabled' => true, 'tagline' => $institution->tagline ?: 'A synthetic institution for exploring Ona Campus']);
        // Policies stay on the platform defaults (e.g. lecturers publish results directly);
        // the approval workflow is opt-in per institution from its settings page.
        $institution->putSettings([
            'registration_requires_approval' => false,
            'max_credits_per_term' => 24,
            'attendance_threshold' => 75,
            'admissions_open' => true,
            'student_id_prefix' => 'DEMO',
            'currency' => 'NGN',
            'bank_payment_instructions' => "Demonstration only, not a real account.\nPay into: Demo Bank Plc, account name Ona Demonstration University Fees, account number 0000000000.",
        ]);

        $code = AcademicCalendar::legacyAcademicYear();
        $session = AcademicSession::withoutGlobalScopes()->firstOrCreate(['university_id' => $institution->id, 'code' => $code], ['name' => str_replace('-', '/', $code)]);
        foreach (['First Semester', 'Second Semester'] as $i => $name) {
            AcademicTerm::withoutGlobalScopes()->firstOrCreate(['academic_session_id' => $session->id, 'sequence' => $i + 1], ['university_id' => $institution->id, 'name' => $name, 'registration_open' => $i === 0]);
        }
        app(AcademicCalendar::class)->makeCurrent(AcademicTerm::withoutGlobalScopes()->where('academic_session_id', $session->id)->where('sequence', 1)->first()->load('session'));

        // No grading scale is seeded: the demo grades on the platform default until an
        // administrator picks a preset (e.g. the Nigerian 5.0 scale) from Grading settings.

        $faculty = Faculty::withoutGlobalScopes()->firstOrCreate(['university_id' => $institution->id, 'name' => 'Faculty of Science and Technology'], ['code' => 'FST']);
        Department::withoutGlobalScopes()->where('university_id', $institution->id)->whereNull('faculty_id')->update(['faculty_id' => $faculty->id]);
        // Demo faculty officers (if any) oversee this faculty.
        \App\Models\User::where('university_id', $institution->id)->whereNull('faculty_id')
            ->whereHas('role', fn ($q) => $q->where('slug', \App\Models\Role::FACULTY_OFFICER))->update(['faculty_id' => $faculty->id]);
        foreach (Department::withoutGlobalScopes()->where('university_id', $institution->id)->get() as $department) {
            Programme::withoutGlobalScopes()->firstOrCreate(
                ['university_id' => $institution->id, 'code' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $department->code ?: $department->name), 0, 6))],
                ['department_id' => $department->id, 'name' => 'B.Sc. ' . $department->name, 'award' => 'B.Sc.', 'duration_years' => 4, 'admissions_open' => true,
                    'description' => 'Synthetic programme for demonstration.']
            );
        }

        $tuition = FeeCategory::withoutGlobalScopes()->firstOrCreate(['university_id' => $institution->id, 'name' => 'Tuition']);
        $levy = FeeCategory::withoutGlobalScopes()->firstOrCreate(['university_id' => $institution->id, 'name' => 'Development levy']);
        FeeStructure::withoutGlobalScopes()->firstOrCreate(['university_id' => $institution->id, 'fee_category_id' => $tuition->id, 'academic_year' => $code, 'level' => null], ['amount' => 150000, 'due_date' => now()->addMonths(2)->toDateString()]);
        FeeStructure::withoutGlobalScopes()->firstOrCreate(['university_id' => $institution->id, 'fee_category_id' => $levy->id, 'academic_year' => $code, 'level' => '1'], ['amount' => 20000, 'due_date' => now()->addMonths(2)->toDateString()]);

        foreach (['Lecture Theatre 1' => 250, 'Lecture Theatre 2' => 180, 'Computer Lab A' => 60, 'Main Exam Hall' => 400] as $name => $capacity) {
            Venue::withoutGlobalScopes()->firstOrCreate(['university_id' => $institution->id, 'name' => $name], ['capacity' => $capacity]);
        }
        foreach ([['Course registration closes', 'registration', 21], ['Mid-semester break', 'holiday', 45], ['First semester examinations begin', 'examination', 90]] as [$title, $cat, $days]) {
            CalendarEntry::withoutGlobalScopes()->firstOrCreate(['university_id' => $institution->id, 'title' => $title], ['category' => $cat, 'starts_on' => now()->addDays($days)->toDateString(), 'is_public' => true]);
        }

        foreach ([Role::REGISTRAR => ['registrar@edusync.com', 'Mr. Babatunde Alao'], Role::BURSAR => ['bursar@edusync.com', 'Mrs. Amaka Chukwuemeka']] as $slug => [$email, $name]) {
            $role = Role::where('slug', $slug)->first();
            if ($role) {
                User::firstOrCreate(['email' => $email], ['role_id' => $role->id, 'university_id' => $institution->id, 'name' => $name, 'password' => 'password', 'is_active' => true, 'email_verified_at' => now()]);
            }
        }

        // Demo officer accounts (synthetic people): HOD and department officer of the demo
        // lecturer's department (Computer Science when present), faculty officer of the faculty.
        $departmentId = \App\Models\Lecturer::withoutGlobalScopes()->whereHas('user', fn ($q) => $q->where('email', 'lecturer@edusync.com'))->value('department_id')
            ?? Department::withoutGlobalScopes()->where('university_id', $institution->id)->orderBy('id')->value('id');
        $officers = [
            Role::HOD => ['hod@edusync.com', 'Dr. Ngozi Adeyemi', ['department_id' => $departmentId]],
            Role::DEPARTMENT_OFFICER => ['department-officer@edusync.com', 'Mr. Tunde Bakare', ['department_id' => $departmentId]],
            Role::FACULTY_OFFICER => ['faculty-officer@edusync.com', 'Mrs. Funmi Okoro', ['faculty_id' => $faculty->id]],
        ];
        foreach ($officers as $slug => [$email, $name, $scope]) {
            $role = Role::where('slug', $slug)->first();
            if ($role) {
                $user = User::firstOrCreate(['email' => $email], ['role_id' => $role->id, 'university_id' => $institution->id, 'name' => $name, 'password' => 'password', 'is_active' => true, 'email_verified_at' => now()]);
                $user->forceFill(array_filter($scope, fn ($v) => $v !== null))->save();
            }
        }
    }
}
