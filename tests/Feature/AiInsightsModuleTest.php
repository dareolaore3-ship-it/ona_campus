<?php

namespace Tests\Feature;

use App\Models\AiInsight;
use App\Models\Department;
use App\Models\Role;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AiInsightsModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_university_admin_generation_is_university_scoped(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $otherUniversity = University::create(['name' => 'Other University', 'code' => 'OTHER-AI', 'status' => 'active']);
        $department = Department::create(['university_id' => $otherUniversity->id, 'name' => 'Other Department', 'code' => 'OD']);
        $otherUser = User::create(['role_id' => Role::where('slug', Role::STUDENT)->value('id'), 'university_id' => $otherUniversity->id, 'name' => 'Other Student', 'email' => 'other-ai@example.com', 'password' => Hash::make('password'), 'is_active' => true]);
        $otherStudent = Student::create(['user_id' => $otherUser->id, 'university_id' => $otherUniversity->id, 'department_id' => $department->id, 'student_id' => 'OTHER-AI-001', 'year' => '1', 'semester' => '1', 'enrollment_status' => 'active']);

        $this->actingAs($admin)->post(route('ai-insights.generate'))->assertRedirect();

        $this->assertGreaterThan(0, AiInsight::whereHas('student', fn ($query) => $query->where('university_id', $admin->university_id))->count());
        $this->assertSame(0, AiInsight::where('student_id', $otherStudent->id)->count());
    }

    public function test_unauthorized_roles_cannot_access_ai_insights(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $user = User::factory()->create(['role_id' => Role::where('slug', Role::COMMUNITY_USER)->value('id')]);

        $this->actingAs($user)->get(route('ai-insights.index'))->assertForbidden();
        $this->actingAs($user)->post(route('ai-insights.generate'))->assertForbidden();
    }

    public function test_admin_cannot_view_an_insight_from_another_university(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $foreignStudent = Student::where('student_id', 'STU-2024-001')->firstOrFail();
        $foreignUniversity = University::create(['name' => 'Foreign University', 'code' => 'FOREIGN-AI', 'status' => 'active']);
        $foreignStudent->update(['university_id' => $foreignUniversity->id]);
        $insight = AiInsight::create(['user_id' => $foreignStudent->user_id, 'student_id' => $foreignStudent->id, 'type' => 'risk_assessment', 'title' => 'Foreign insight', 'content' => 'Private', 'category' => 'risk', 'severity' => 'high', 'generated_at' => now()]);

        $this->actingAs($admin)->get(route('ai-insights.show', $insight))->assertForbidden();
    }
}
