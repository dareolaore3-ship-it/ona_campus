<?php

namespace Tests\Feature;

use App\Models\ParentChildLink;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;
use App\Models\Notification;
use App\Models\Department;
use App\Models\University;
use App\Models\Role;
use App\Models\Invoice;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentStudentConnectionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_request_is_visible_on_dashboard_and_rejection_is_timestamped(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $parent = ParentModel::whereHas('user', fn ($query) => $query->where('email', 'parent@edusync.com'))->firstOrFail();
        $student = Student::where('student_id', 'STU-2024-002')->firstOrFail();
        $link = ParentChildLink::create([
            'parent_id' => $parent->id,
            'student_id' => $student->id,
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        $this->actingAs($student->user)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Parent connection request')
            ->assertSee($parent->user->name)
            ->assertSee('Review request');

        $this->actingAs($student->user)->get(route('student.parent-requests'))
            ->assertOk()
            ->assertSee('Accept Request')
            ->assertSee('Reject Request');

        $this->post(route('student.parent-requests.reject', $link))->assertRedirect();
        $link->refresh();
        $this->assertSame('rejected', $link->status);
        $this->assertNotNull($link->rejected_at);
        $this->assertDatabaseMissing('parent_child_links', ['id' => $link->id, 'status' => 'pending']);
    }

    public function test_connection_notification_is_clickable_without_approving_request(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $parent = ParentModel::whereHas('user', fn ($query) => $query->where('email', 'parent@edusync.com'))->firstOrFail();
        $student = Student::where('student_id', 'STU-2024-002')->firstOrFail();
        $this->actingAs($parent->user)->post(route('parent.connect-child.store'), ['student_id' => $student->student_id])->assertRedirect();
        $notification = Notification::where('user_id', $student->user_id)->where('category', 'parent_connection')->latest()->firstOrFail();
        $this->assertSame(route('student.parent-requests'), $notification->action_url);
        $this->actingAs($student->user)->get(route('student.notifications.open', $notification))
            ->assertRedirect(route('student.parent-requests'));
        $this->assertTrue($notification->fresh()->is_read);
        $this->assertSame('pending', ParentChildLink::where('parent_id', $parent->id)->where('student_id', $student->id)->firstOrFail()->status);
    }

    public function test_parent_cannot_request_a_student_from_another_university(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $parent = ParentModel::whereHas('user', fn ($query) => $query->where('email', 'parent@edusync.com'))->firstOrFail();
        $university = University::create(['name' => 'Other University', 'code' => 'PARENT-OTHER', 'status' => 'active']);
        $department = Department::create(['university_id' => $university->id, 'name' => 'Other Department', 'code' => 'POD']);
        $user = User::create(['role_id' => Role::where('slug', Role::STUDENT)->value('id'), 'university_id' => $university->id, 'name' => 'Foreign Student', 'email' => 'foreign-parent@example.com', 'password' => Hash::make('password'), 'is_active' => true]);
        $student = Student::create(['user_id' => $user->id, 'university_id' => $university->id, 'department_id' => $department->id, 'student_id' => 'FOREIGN-PARENT-001', 'year' => '1', 'semester' => '1', 'enrollment_status' => 'active']);

        $this->actingAs($parent->user)->post(route('parent.connect-child.store'), ['student_id' => $student->student_id])
            ->assertSessionHasErrors('student_id');
        $this->assertDatabaseMissing('parent_child_links', ['parent_id' => $parent->id, 'student_id' => $student->id]);
    }

    public function test_cross_university_approved_links_do_not_grant_parent_access(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $parent = ParentModel::whereHas('user', fn ($query) => $query->where('email', 'parent@edusync.com'))->firstOrFail();
        $university = University::create(['name' => 'Legacy University', 'code' => 'PARENT-LEGACY', 'status' => 'active']);
        $department = Department::create(['university_id' => $university->id, 'name' => 'Legacy Department', 'code' => 'PLD']);
        $user = User::create(['role_id' => Role::where('slug', Role::STUDENT)->value('id'), 'university_id' => $university->id, 'name' => 'Legacy Student', 'email' => 'legacy-parent@example.com', 'password' => Hash::make('password'), 'is_active' => true]);
        $student = Student::create(['user_id' => $user->id, 'university_id' => $university->id, 'department_id' => $department->id, 'student_id' => 'LEGACY-PARENT-001', 'year' => '1', 'semester' => '1', 'enrollment_status' => 'active']);
        ParentChildLink::create(['parent_id' => $parent->id, 'student_id' => $student->id, 'status' => 'approved', 'requested_at' => now(), 'approved_at' => now(), 'verified_at' => now()]);

        $this->assertFalse($parent->students()->whereKey($student->id)->exists());
        // Tenant isolation: another institution's student is not resolvable at all (404).
        $this->actingAs($parent->user)->get(route('parent.children.performance', $student))->assertNotFound();
    }

    public function test_parent_can_view_one_two_or_three_approved_children_and_switch_selected_child(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $parent = ParentModel::whereHas('user', fn ($query) => $query->where('email', 'parent@edusync.com'))->firstOrFail();
        $children = Student::whereIn('student_id', ['STU-2024-001', 'STU-2024-002', 'STU-2024-003'])->get()->keyBy('student_id');

        foreach (['STU-2024-002', 'STU-2024-003'] as $studentId) {
            ParentChildLink::updateOrCreate(
                ['parent_id' => $parent->id, 'student_id' => $children[$studentId]->id],
                ['status' => 'approved', 'requested_at' => now(), 'approved_at' => now(), 'verified_at' => now(), 'rejected_at' => null]
            );
        }

        $this->recordFee(['student_id' => $children['STU-2024-001']->id, 'transaction_id' => 'PARENT-MULTI-001', 'reference_number' => 'PARENT-MULTI-001', 'type' => 'tuition', 'amount' => 1000, 'paid_amount' => 1000, 'balance' => 0, 'status' => 'paid']);
        $this->recordFee(['student_id' => $children['STU-2024-002']->id, 'transaction_id' => 'PARENT-MULTI-002', 'reference_number' => 'PARENT-MULTI-002', 'type' => 'tuition', 'amount' => 2000, 'paid_amount' => 500, 'balance' => 1500, 'status' => 'partial']);
        $this->recordFee(['student_id' => $children['STU-2024-003']->id, 'transaction_id' => 'PARENT-MULTI-003', 'reference_number' => 'PARENT-MULTI-003', 'type' => 'tuition', 'amount' => 3000, 'paid_amount' => 0, 'balance' => 3000, 'status' => 'pending']);

        $this->actingAs($parent->user)->get(route('parent.dashboard'))
            ->assertOk()
            ->assertSee($children['STU-2024-001']->user->name)
            ->assertSee($children['STU-2024-002']->user->name)
            ->assertSee($children['STU-2024-003']->user->name);

        $this->actingAs($parent->user)->get(route('parent.fee-tracking'))
            ->assertOk()
            ->assertSee('PARENT-MULTI-001')
            ->assertSee('PARENT-MULTI-002')
            ->assertSee('PARENT-MULTI-003');

        $this->actingAs($parent->user)->get(route('parent.academic-progress', ['student_id' => $children['STU-2024-002']->id]))
            ->assertOk()
            ->assertSee($children['STU-2024-002']->user->name)
            ->assertSee('selected');
        $this->actingAs($parent->user)->get(route('parent.attendance-reports', ['student_id' => $children['STU-2024-003']->id]))
            ->assertOk()
            ->assertSee($children['STU-2024-003']->user->name)
            ->assertSee('selected');
    }

    public function test_parent_cannot_switch_to_an_unapproved_student_by_parameter_or_url(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $parent = ParentModel::whereHas('user', fn ($query) => $query->where('email', 'parent@edusync.com'))->firstOrFail();
        $student = Student::where('student_id', 'STU-2024-002')->firstOrFail();

        $this->actingAs($parent->user)->get(route('parent.children.performance', $student))->assertForbidden();
        $this->actingAs($parent->user)->get(route('parent.academic-progress', ['student_id' => $student->id]))->assertForbidden();
        $this->actingAs($parent->user)->get(route('parent.attendance-reports', ['student_id' => $student->id]))->assertForbidden();
    }
}
