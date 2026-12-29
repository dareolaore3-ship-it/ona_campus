<?php

namespace Tests\Feature;

use App\Models\ParentChildLink;
use App\Models\ParentModel;
use App\Models\Result;
use App\Models\Student;
use App\Services\AcademicPerformanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentAcademicProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_progress_matches_student_analytics_and_excludes_drafts(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->seed(\Database\Seeders\DemonstrationResultsSeeder::class);
        $parent = ParentModel::whereHas('user', fn ($query) => $query->where('email', 'parent@edusync.com'))->firstOrFail();
        $children = Student::whereIn('student_id', ['STU-2024-001', 'STU-2024-002', 'STU-2024-003'])->get()->keyBy('student_id');
        foreach ($children as $child) {
            ParentChildLink::updateOrCreate(['parent_id' => $parent->id, 'student_id' => $child->id], ['status' => 'approved', 'requested_at' => now(), 'approved_at' => now(), 'verified_at' => now()]);
        }

        foreach ($children as $child) {
            $expected = app(AcademicPerformanceService::class)->analyze($child->fresh());
            $response = $this->actingAs($parent->user)->get(route('parent.academic-progress', ['student_id' => $child->id]));
            $response->assertOk()->assertSee((string) ($expected['cgpa'] ?? 'N/A'))->assertSee($expected['academic_status']);
        }

        $this->assertSame(2, Result::where('remarks', 'DEMO-RES-C-DRAFT-001')->firstOrFail()->student->results()->where('status', 'published')->count());
    }

    public function test_parent_cannot_view_unapproved_or_cross_university_progress(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $parent = ParentModel::whereHas('user', fn ($query) => $query->where('email', 'parent@edusync.com'))->firstOrFail();
        $child = Student::where('student_id', 'STU-2024-002')->firstOrFail();

        $this->actingAs($parent->user)->get(route('parent.academic-progress', ['student_id' => $child->id]))->assertForbidden();
    }

    public function test_parent_with_no_selected_child_gets_safe_empty_state(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $parent = ParentModel::whereHas('user', fn ($query) => $query->where('email', 'parent@edusync.com'))->firstOrFail();
        ParentChildLink::where('parent_id', $parent->id)->delete();

        $this->actingAs($parent->user)->get(route('parent.academic-progress'))->assertOk()->assertSee('Select a child to view academic progress');
    }
}
