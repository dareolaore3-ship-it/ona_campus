<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Role;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficerWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_hod_and_department_officer_are_scoped_to_their_department(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $university = University::firstOrFail();
        $departments = Department::where('university_id', $university->id)->take(2)->get();
        $this->assertCount(2, $departments);

        foreach ([Role::HOD, Role::DEPARTMENT_OFFICER] as $role) {
            $user = User::factory()->create([
                'role_id' => Role::where('slug', $role)->value('id'),
                'university_id' => $university->id,
                'department_id' => $departments[0]->id,
            ]);
            $this->assertSame($role, $user->fresh()->role->slug);
            $this->assertTrue((bool) $user->fresh()->is_active);

            $response = $this->actingAs($user)->get(route(str_replace('-', '.', $role) . '.students'))
                ->assertOk()->assertSee($departments[0]->students()->firstOrFail()->student_id);
            if ($otherStudent = $departments[1]->students()->first()) {
                $response->assertDontSee($otherStudent->student_id);
            }
            $this->actingAs($user)->get(route(str_replace('-', '.', $role) . '.lecturers'))->assertOk();
            $this->actingAs($user)->get(route(str_replace('-', '.', $role) . '.courses'))->assertOk();
        }
    }

    public function test_faculty_officer_is_university_scoped_without_fake_faculty_data(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $university = University::firstOrFail();
        $officer = User::factory()->create([
            'role_id' => Role::where('slug', Role::FACULTY_OFFICER)->value('id'),
            'university_id' => $university->id,
        ]);
        $this->assertSame(Role::FACULTY_OFFICER, $officer->fresh()->role->slug);
        $this->assertTrue((bool) $officer->fresh()->is_active);
        $this->assertTrue($officer->hasRole(Role::FACULTY_OFFICER));

        $this->actingAs($officer)->get(route('faculty.officer.dashboard'))->assertOk()->assertSee('University-wide scope');
        $this->actingAs($officer)->get(route('faculty.officer.students'))->assertOk();
        $this->actingAs($officer)->get(route('faculty.officer.courses'))->assertOk();
        $this->actingAs($officer)->get(route('superadmin.users'))->assertForbidden();
    }
}
