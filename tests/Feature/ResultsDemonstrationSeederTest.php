<?php

namespace Tests\Feature;

use App\Models\Result;
use App\Models\Student;
use App\Services\AcademicPerformanceService;
use Database\Seeders\DemonstrationResultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResultsDemonstrationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_results_demo_seeder_is_valid_and_idempotent(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->seed(DemonstrationResultsSeeder::class);
        $firstCount = Result::where('remarks', 'like', 'DEMO-RES-%')->count();

        $this->seed(DemonstrationResultsSeeder::class);

        $this->assertSame($firstCount, Result::where('remarks', 'like', 'DEMO-RES-%')->count());
        $this->assertSame(10, $firstCount);
        $this->assertEquals(0, Result::where('remarks', 'DEMO-RES-B-003')->firstOrFail()->grade_points);
        $this->assertSame('draft', Result::where('remarks', 'DEMO-RES-C-DRAFT-001')->firstOrFail()->status);

        foreach (Result::where('remarks', 'like', 'DEMO-RES-%')->get() as $result) {
            $this->assertNotNull($result->student);
            $this->assertNotNull($result->course);
            $this->assertTrue($result->student->enrollments()->where('course_id', $result->course_id)->where('semester', $result->semester)->where('academic_year', $result->academic_year)->where('status', 'enrolled')->exists());
        }

        $students = Student::whereIn('id', Result::where('remarks', 'like', 'DEMO-RES-%')->pluck('student_id'))->get();
        $this->assertCount(3, $students);
        $this->assertGreaterThan(0, Result::where('remarks', 'like', 'DEMO-RES-%')->where('status', 'published')->count());

        $performance = app(AcademicPerformanceService::class)->analyze($students->sortBy('id')->last());
        $this->assertCount(2, $performance['results']);
    }
}
