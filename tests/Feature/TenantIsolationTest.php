<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Discussion;
use App\Models\Student;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use BuildsInstitutions, RefreshDatabase;

    public function test_global_scope_limits_tenant_models_to_the_active_institution(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');

        $tenant = app(TenantContext::class);
        $tenant->set($a['institution']->id);

        $this->assertSame([$a['course']->id], Course::pluck('id')->all());
        $this->assertNull(Student::find($b['student']->id));
        $this->assertSame(1, Student::count());

        $tenant->clear();
        $this->assertSame(2, Student::count(), 'Without a tenant (console, super admin) all institutions are visible.');
    }

    public function test_creating_a_record_for_another_institution_is_refused_while_a_tenant_is_active(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        app(TenantContext::class)->set($a['institution']->id);

        $this->expectException(\DomainException::class);
        Course::create(['university_id' => $b['institution']->id, 'name' => 'Smuggled', 'code' => 'X1']);
    }

    public function test_missing_institution_id_is_filled_from_the_tenant(): void
    {
        $a = $this->makeInstitution('AAA');
        app(TenantContext::class)->set($a['institution']->id);

        $course = Course::create(['name' => 'Auto-scoped', 'code' => 'AUTO-1', 'department_id' => $a['department']->id]);
        $this->assertSame($a['institution']->id, $course->university_id);
    }

    public function test_tenant_context_does_not_leak_past_the_request(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->actingAs($a['admin'])->get(route('universityadmin.courses'))->assertOk();

        $this->assertFalse(app(TenantContext::class)->active());
    }

    public function test_admin_cannot_open_or_change_another_institutions_course(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');

        $this->actingAs($a['admin'])->get(route('universityadmin.courses.edit', $b['course']))->assertNotFound();
        $this->actingAs($a['admin'])->put(route('universityadmin.courses.update', $b['course']), ['name' => 'Hijacked', 'code' => 'H'])->assertNotFound();
        $this->assertSame('Course BBB', $b['course']->fresh()->name);
    }

    public function test_admin_lists_show_only_own_institution(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');

        $this->actingAs($a['admin'])->get(route('universityadmin.students'))
            ->assertOk()->assertSee($a['student']->student_id)->assertDontSee($b['student']->student_id);
        $this->actingAs($a['admin'])->get(route('universityadmin.courses'))
            ->assertOk()->assertSee('C-AAA')->assertDontSee('C-BBB');
    }

    public function test_lecturer_cannot_view_students_outside_their_courses_or_institution(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');

        // Another institution's student: invisible.
        $this->actingAs($a['lecturer']->user)->get(route('lecturer.students.performance', $b['student']))->assertNotFound();
        // Same institution but not enrolled in the lecturer's course: forbidden.
        $this->actingAs($a['lecturer']->user)->get(route('lecturer.students.performance', $a['student']))->assertForbidden();
    }

    public function test_community_discussions_are_private_to_each_institution(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $postB = Discussion::create(['user_id' => $b['student']->user_id, 'university_id' => $b['institution']->id, 'title' => 'Only for BBB', 'content' => 'x', 'category' => 'general', 'status' => 'active']);
        $postA = Discussion::create(['user_id' => $a['student']->user_id, 'university_id' => $a['institution']->id, 'title' => 'Only for AAA', 'content' => 'x', 'category' => 'general', 'status' => 'active']);

        $this->actingAs($a['student']->user)->get(route('community.index'))->assertOk()->assertSee('Only for AAA')->assertDontSee('Only for BBB');
        $this->actingAs($a['student']->user)->get(route('community.show', $postB))->assertNotFound();
        $this->actingAs($a['student']->user)->post(route('community.comments.store', $postB), ['content' => 'hello'])->assertNotFound();

        // An institution admin can moderate their own institution's posts only.
        $this->actingAs($a['admin'])->delete(route('community.destroy', $postB))->assertNotFound();
        $this->assertDatabaseHas('discussions', ['id' => $postB->id]);
        $this->actingAs($a['admin'])->delete(route('community.destroy', $postA))->assertRedirect();
        $this->assertDatabaseMissing('discussions', ['id' => $postA->id]);
    }

    public function test_new_discussions_belong_to_the_authors_institution(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->actingAs($a['student']->user)->post(route('community.store'), ['title' => 'Hello', 'content' => 'World', 'category' => 'general'])->assertRedirect();
        $this->assertDatabaseHas('discussions', ['title' => 'Hello', 'university_id' => $a['institution']->id]);
    }

    public function test_members_of_a_suspended_institution_are_signed_out(): void
    {
        $a = $this->makeInstitution('AAA');
        $a['institution']->update(['status' => 'suspended']);

        $this->actingAs($a['student']->user)->get(route('student.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
