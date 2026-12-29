<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use App\Models\University;
use App\Models\Department;
use App\Models\Student;
use App\Models\Lecturer;
use App\Models\ParentModel;
use App\Models\ParentChildLink;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    use \Database\Seeders\Concerns\RefusesProduction;

    public function run(): void
    {
        $this->refuseInProduction();

        // Get roles
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        $universityAdminRole = Role::where('slug', 'university-admin')->first();
        $lecturerRole = Role::where('slug', 'lecturer')->first();
        $studentRole = Role::where('slug', 'student')->first();
        $parentRole = Role::where('slug', 'parent')->first();

        // Create a university first
        $university = University::firstOrCreate(
            ['code' => 'DEMO-UNI'],
            [
                'name' => 'Ona Demonstration University',
                'description' => 'A fictional university used to demonstrate Ona Campus. Every person, address and record in it is synthetic.',
                'address' => 'Plot 7, Unity Close, Iworoko Road',
                'city' => 'Ado-Ekiti',
                'state' => 'Ekiti',
                'country' => 'Nigeria',
                'phone' => '+234 800 000 0100',
                'email' => 'info@ona-demo.example',
                'status' => 'active',
            ]
        );

        // Create departments
        $departments = [
            ['name' => 'Computer Science', 'code' => 'CSC', 'university_id' => $university->id],
            ['name' => 'Mathematics', 'code' => 'MTH', 'university_id' => $university->id],
            ['name' => 'Physics', 'code' => 'PHY', 'university_id' => $university->id],
            ['name' => 'Accounting', 'code' => 'ACC', 'university_id' => $university->id],
            ['name' => 'Electrical and Electronic Engineering', 'code' => 'EEE', 'university_id' => $university->id],
        ];

        foreach ($departments as $dept) {
            Department::firstOrCreate(['code' => $dept['code'], 'university_id' => $university->id], $dept);
        }

        $departmentIds = Department::where('university_id', $university->id)->pluck('id')->toArray();

        // Create Super Admin
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@edusync.com'],
            [
                'role_id' => $superAdminRole->id,
                'university_id' => null,
                'name' => 'Platform Administrator',
                'password' => Hash::make('password'),
                'phone' => '+234 800 000 0001',
                'is_active' => true,
            ]
        );

        // Create University Admin
        $uniAdmin = User::firstOrCreate(
            ['email' => 'university@edusync.com'],
            [
                'role_id' => $universityAdminRole->id,
                'university_id' => $university->id,
                'name' => 'Mrs. Folake Adeyemi-Coker',
                'password' => Hash::make('password'),
                'phone' => '+234 800 000 0002',
                'is_active' => true,
            ]
        );

        // Update university admin
        $university->update(['admin_id' => $uniAdmin->id]);

        // Create demo lecturer
        $lecturerUser = User::firstOrCreate(
            ['email' => 'lecturer@edusync.com'],
            [
                'role_id' => $lecturerRole->id,
                'university_id' => $university->id,
                'name' => 'Dr. Kehinde Oladipo',
                'password' => Hash::make('password'),
                'phone' => '+234 800 000 0003',
                'is_active' => true,
            ]
        );

        Lecturer::firstOrCreate(
            ['user_id' => $lecturerUser->id],
            [
                'university_id' => $university->id,
                'department_id' => $departmentIds[0],
                'employee_id' => 'EMP-001',
                'qualification' => 'Ph.D. in Computer Science',
                'specialization' => 'Software Engineering',
                'employment_type' => 'full_time',
                'joining_date' => now()->subYears(3),
            ]
        );

        // Create demo student
        $studentUser = User::firstOrCreate(
            ['email' => 'student@edusync.com'],
            [
                'role_id' => $studentRole->id,
                'university_id' => $university->id,
                'name' => 'Tobiloba Adewale',
                'password' => Hash::make('password'),
                'phone' => '+234 800 000 0004',
                'date_of_birth' => '2005-05-15',
                'gender' => 'male',
                'is_active' => true,
            ]
        );

        Student::firstOrCreate(
            ['user_id' => $studentUser->id],
            [
                'university_id' => $university->id,
                'department_id' => $departmentIds[0],
                'student_id' => 'STU-2024-001',
                'year' => '2',
                'semester' => '1',
                'enrollment_date' => now()->subYear(),
                'cgpa' => 3.50,
                'total_credits' => 45,
            ]
        );

        // Create demo parent
        $parentUser = User::firstOrCreate(
            ['email' => 'parent@edusync.com'],
            [
                'role_id' => $parentRole->id,
                'university_id' => $university->id,
                'name' => 'Mr. Segun Adewale',
                'password' => Hash::make('password'),
                'phone' => '+234 800 000 0005',
                'is_active' => true,
            ]
        );

        $parent = ParentModel::firstOrCreate(
            ['user_id' => $parentUser->id],
            [
                'parent_id' => 'PAR-2024-001',
                'occupation' => 'Civil servant',
                'relationship' => 'father',
                'emergency_contact' => '+234 800 000 0006',
            ]
        );

        // Link parent to student
        $student = Student::where('user_id', $studentUser->id)->first();
        if ($student && !$parent->students->contains($student->id)) {
            ParentChildLink::updateOrCreate(
                ['parent_id' => $parent->id, 'student_id' => $student->id],
                ['status' => 'approved', 'requested_at' => now(), 'approved_at' => now(), 'verified_at' => now()]
            );
        }

        // Create additional sample data
        $this->createAdditionalStudents($university->id, $studentRole->id, $departmentIds);
        $this->createAdditionalLecturers($university->id, $lecturerRole->id, $departmentIds);

        $this->command->info('Demo users created successfully. Credentials are not printed; use the approved local setup process to provision access.');
    }

    private function createAdditionalStudents(int $universityId, int $roleId, array $departmentIds): void
    {
        // Synthetic Nigerian names; any resemblance to real people is coincidental.
        $firstNames = ['Chiamaka', 'Ifeoluwa', 'Emeka', 'Aisha', 'Oluwaseun', 'Ngozi', 'Ibrahim', 'Temitope', 'Chukwudi', 'Zainab'];
        $lastNames = ['Okonkwo', 'Bamidele', 'Nwosu', 'Bello', 'Ogunleye', 'Eze', 'Musa', 'Fashola', 'Obi', 'Abubakar'];

        for ($i = 0; $i < 10; $i++) {
            $name = $firstNames[$i] . ' ' . $lastNames[$i];
            $email = strtolower(str_replace(' ', '.', $name)) . '@edusync.com';

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'role_id' => $roleId,
                    'university_id' => $universityId,
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ]
            );

            Student::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'university_id' => $universityId,
                    'department_id' => $departmentIds[$i % count($departmentIds)],
                    'student_id' => 'STU-2024-' . str_pad((string)($i + 2), 3, '0', STR_PAD_LEFT),
                    'year' => (string) ($i % 2 + 1),
                    'semester' => '1',
                    'enrollment_date' => now()->subMonths($i % 2 ? 14 : 2),
                    'cgpa' => round(2 + fmod($i * 0.37, 2), 2),
                    'total_credits' => $i % 2 ? 36 : 0,
                ]
            );
        }
    }

    private function createAdditionalLecturers(int $universityId, int $roleId, array $departmentIds): void
    {
        // Index i joins department i (Computer Science, Mathematics, Physics, Accounting, EEE).
        $names = ['Dr. Ikechukwu Nnamdi', 'Prof. Adebayo Ogunjimi', 'Dr. Halima Yusuf', 'Prof. Chinedu Okeke', 'Dr. Funmilayo Ajayi'];
        $specializations = ['Data Communication', 'Applied Mathematics', 'Condensed Matter Physics', 'Financial Accounting', 'Power Systems'];

        foreach ($names as $i => $name) {
            $email = strtolower(str_replace(['Prof. ', 'Dr. ', ' '], ['', '', '.'], $name)) . '@edusync.com';

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'role_id' => $roleId,
                    'university_id' => $universityId,
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ]
            );

            Lecturer::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'university_id' => $universityId,
                    'department_id' => $departmentIds[$i % count($departmentIds)],
                    'employee_id' => 'EMP-' . str_pad((string)($i + 2), 3, '0', STR_PAD_LEFT),
                    'qualification' => 'Ph.D.',
                    'specialization' => $specializations[$i],
                    'employment_type' => 'full_time',
                    'joining_date' => now()->subYears($i + 1),
                ]
            );
        }
    }
}
