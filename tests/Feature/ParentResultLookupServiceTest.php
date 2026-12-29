<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\ParentChildLink;
use App\Models\ParentModel;
use App\Models\Result;
use App\Models\Role;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use App\Services\ParentResultLookupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentResultLookupServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_published_results_for_an_approved_child(): void
    {
        [$parent, $student] = $this->createParentAndStudent('08012345678', 'approved');
        $this->createResult($student, 'published');

        $service = app(ParentResultLookupService::class);

        $this->assertSame($parent->id, $service->findParentByPhone('2348012345678')?->id);
        $this->assertCount(1, $service->approvedStudentsForPhone('2348012345678'));
        $this->assertCount(1, $service->publishedResultsForStudent('2348012345678', $student->student_id));
    }

    public function test_it_does_not_return_results_for_an_unlinked_student(): void
    {
        [, $linkedStudent] = $this->createParentAndStudent('08012345678', 'approved');
        [, $unlinkedStudent] = $this->createParentAndStudent('08087654321', 'approved');
        $this->createResult($linkedStudent, 'published');
        $this->createResult($unlinkedStudent, 'published');

        $service = app(ParentResultLookupService::class);

        $this->assertCount(0, $service->publishedResultsForStudent('08012345678', $unlinkedStudent->student_id));
        $this->assertCount(1, $service->publishedResultsForStudent('08012345678', $linkedStudent->student_id));
    }

    public function test_it_does_not_return_results_for_an_unapproved_relationship(): void
    {
        [, $student] = $this->createParentAndStudent('08012345678', 'pending');
        $this->createResult($student, 'published');

        $service = app(ParentResultLookupService::class);

        $this->assertCount(0, $service->approvedStudentsForPhone('08012345678'));
        $this->assertCount(0, $service->publishedResultsForStudent('08012345678', $student->student_id));
    }

    public function test_it_does_not_return_unpublished_results(): void
    {
        [, $student] = $this->createParentAndStudent('08012345678', 'approved');
        $this->createResult($student, 'draft');

        $this->assertCount(
            0,
            app(ParentResultLookupService::class)->publishedResultsForStudent('08012345678', $student->student_id),
        );
    }

    public function test_common_nigerian_phone_formats_resolve_to_the_same_parent(): void
    {
        [$parent] = $this->createParentAndStudent('08012345678', 'approved');
        $service = app(ParentResultLookupService::class);

        $this->assertSame($parent->id, $service->findParentByPhone('08012345678')?->id);
        $this->assertSame($parent->id, $service->findParentByPhone('2348012345678')?->id);
    }

    private function createParentAndStudent(string $phone, string $linkStatus): array
    {
        $role = Role::firstOrCreate(
            ['slug' => Role::PARENT],
            ['name' => 'Parent', 'is_active' => true],
        );
        $studentRole = Role::firstOrCreate(
            ['slug' => Role::STUDENT],
            ['name' => 'Student', 'is_active' => true],
        );
        $university = University::create(['name' => 'Lookup Test University', 'status' => 'active']);
        $parentUser = User::factory()->create([
            'role_id' => $role->id,
            'university_id' => $university->id,
            'phone' => $phone,
        ]);
        $parent = ParentModel::create(['user_id' => $parentUser->id, 'parent_id' => 'PAR-TEST-'.$parentUser->id]);
        $studentUser = User::factory()->create([
            'role_id' => $studentRole->id,
            'university_id' => $university->id,
        ]);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'university_id' => $university->id,
            'student_id' => 'STU-TEST-'.$studentUser->id,
            'year' => '1',
            'semester' => '1',
            'enrollment_status' => 'active',
        ]);
        ParentChildLink::create([
            'parent_id' => $parent->id,
            'student_id' => $student->id,
            'status' => $linkStatus,
            'verified_at' => $linkStatus === 'approved' ? now() : null,
        ]);

        return [$parent, $student];
    }

    private function createResult(Student $student, string $status): Result
    {
        $course = Course::create([
            'university_id' => $student->university_id,
            'code' => 'TST101',
            'name' => 'Lookup Test Course',
            'year' => '1',
            'semester' => '1',
            'type' => 'core',
            'status' => 'active',
        ]);

        return Result::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'semester' => '1',
            'academic_year' => '2026-2027',
            'total_score' => 75,
            'grade' => 'A',
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
        ]);
    }
}
