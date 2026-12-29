<?php

namespace Tests\Feature;

use App\Models\AiInsight;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Comment;
use App\Models\Course;
use App\Models\Discussion;
use App\Models\Enrollment;
use App\Models\Message;
use App\Models\Role;
use App\Models\Result;
use App\Models\Student;
use App\Models\Timetable;
use App\Models\ParentChildLink;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FunctionalWorkflowAuditTest extends TestCase
{
    use RefreshDatabase;

    private function seedDemo(): array
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $studentUser = User::where('email', 'student@edusync.com')->firstOrFail();
        $lecturerUser = User::where('email', 'lecturer@edusync.com')->firstOrFail();
        $course = Course::create([
            'university_id' => $studentUser->university_id,
            'department_id' => $studentUser->student->department_id,
            'lecturer_id' => $lecturerUser->lecturer->id,
            'code' => 'CS-AUDIT-101',
            'name' => 'Functional Audit Course',
            'credits' => 3,
            'year' => '2',
            'semester' => '1',
            'type' => 'core',
            'hours_per_week' => 3,
            'max_students' => 30,
            'status' => 'active',
        ]);

        return [$studentUser, $lecturerUser, $studentUser->student, $course];
    }

    public function test_student_can_enroll_and_drop_course(): void
    {
        [$studentUser, , $student, $course] = $this->seedDemo();

        $this->actingAs($studentUser)
            ->post(route('student.courses.enroll'), ['course_id' => $course->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'enrolled',
        ]);

        $enrollment = Enrollment::where('student_id', $student->id)->where('course_id', $course->id)->firstOrFail();
        $this->post(route('student.enrollments.drop', $enrollment))->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'status' => 'dropped']);
        $this->get(route('student.courses'))->assertOk()->assertSee('No registered courses yet');
    }

    public function test_student_registration_rejects_duplicates_and_ineligible_courses(): void
    {
        [$studentUser, , $student, $course] = $this->seedDemo();

        $this->actingAs($studentUser)
            ->post(route('student.courses.enroll'), ['course_id' => $course->id])
            ->assertSessionHas('success');
        $this->post(route('student.courses.enroll'), ['course_id' => $course->id])
            ->assertSessionHas('error');
        $this->assertSame(1, Enrollment::where('student_id', $student->id)
            ->where('course_id', $course->id)->where('status', 'enrolled')->count());

        $ineligible = Course::create([
            'university_id' => $student->university_id,
            'department_id' => $student->department_id,
            'lecturer_id' => $course->lecturer_id,
            'code' => 'CS-AUDIT-301', 'name' => 'Ineligible Course', 'credits' => 3,
            'year' => '3', 'semester' => $student->semester, 'type' => 'core',
            'hours_per_week' => 3, 'max_students' => 30, 'status' => 'active',
        ]);
        $this->post(route('student.courses.enroll'), ['course_id' => $ineligible->id])->assertForbidden();
        $this->assertDatabaseMissing('enrollments', ['student_id' => $student->id, 'course_id' => $ineligible->id]);
    }

    public function test_demo_institution_keeps_direct_publishing_default(): void
    {
        [$studentUser] = $this->seedDemo();
        $this->assertFalse((bool) $studentUser->university->setting('results_require_approval'));
    }

    public function test_lecturer_publish_only_submits_when_institution_requires_approval(): void
    {
        [, $lecturerUser, $student, $course] = $this->seedDemo();
        $lecturerUser->university->putSettings(['results_require_approval' => true]);
        Enrollment::create([
            'student_id' => $student->id, 'course_id' => $course->id, 'lecturer_id' => $course->lecturer_id,
            'semester' => '1', 'academic_year' => now()->year . '-' . (now()->year + 1),
            'status' => 'enrolled', 'enrollment_date' => now(),
        ]);
        \App\Models\GradingScale::createFromPreset($course->university_id, 'school_percentage');
        $period = ['academic_year' => now()->year . '-' . (now()->year + 1), 'semester' => '1'];
        $this->actingAs($lecturerUser)->post(route('lecturer.gradebook.save', [$course] + $period), ['scores' => [$student->id => ['ca' => 32, 'exam' => 50]]])->assertSessionHas('success');
        $result = Result::firstOrFail();
        $this->post(route('lecturer.gradebook.submit', [$course] + $period))->assertSessionHas('success');
        $this->assertDatabaseHas('results', ['id' => $result->id, 'status' => 'draft', 'approval_stage' => 'submitted']);
    }

    public function test_lecturer_can_submit_update_and_publish_attendance_and_results(): void
    {
        [$studentUser, $lecturerUser, $student, $course] = $this->seedDemo();
        Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'lecturer_id' => $course->lecturer_id,
            'semester' => '1',
            'academic_year' => now()->year . '-' . (now()->year + 1),
            'status' => 'enrolled',
            'enrollment_date' => now(),
        ]);

        $attendanceData = [
            'course_id' => $course->id,
            'date' => now()->toDateString(),
            'attendance' => [['student_id' => $student->id, 'status' => 'present', 'remarks' => 'On time']],
        ];
        $this->actingAs($lecturerUser)->post(route('lecturer.attendance.store'), $attendanceData)->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('attendance', ['student_id' => $student->id, 'course_id' => $course->id, 'status' => 'present']);
        $attendanceData['attendance'][0]['status'] = 'excused';
        $this->post(route('lecturer.attendance.store'), $attendanceData)->assertRedirect();
        $this->assertDatabaseHas('attendance', ['student_id' => $student->id, 'course_id' => $course->id, 'status' => 'excused']);

        \App\Models\GradingScale::createFromPreset($course->university_id, 'school_percentage');
        $period = ['academic_year' => now()->year . '-' . (now()->year + 1), 'semester' => '1'];
        $this->post(route('lecturer.gradebook.save', [$course] + $period), ['scores' => [$student->id => ['ca' => 32, 'exam' => 50]]])->assertRedirect()->assertSessionHas('success');
        $result = \App\Models\Result::firstOrFail();
        $this->assertSame('A', $result->grade);
        $this->actingAs($lecturerUser)->get(route('lecturer.gradebook', [$course] + $period))->assertOk()->assertSee($student->student_id);
        $this->post(route('lecturer.gradebook.save', [$course] + $period), ['scores' => [$student->id => ['ca' => 38, 'exam' => 50]]])->assertRedirect();
        $this->assertSame(1, Result::where('student_id', $student->id)->where('course_id', $course->id)->count());
        $this->assertSame('38.00', (string) Result::first()->ca_score);
        $this->post(route('lecturer.gradebook.save', [$course] + $period), ['scores' => [$student->id => ['ca' => 38, 'exam' => 101]]])->assertSessionHasErrors();
        $this->post(route('lecturer.gradebook.submit', [$course] + $period))->assertSessionHas('success');
        $admin = \App\Models\User::where('university_id', $course->university_id)->whereHas('role', fn ($q) => $q->where('slug', 'university-admin'))->firstOrFail();
        $this->actingAs($admin)->post(route('universityadmin.results.decide', [$course] + $period), ['action' => 'approve'])->assertSessionHas('success');
        $this->post(route('universityadmin.results.decide', [$course] + $period), ['action' => 'publish'])->assertSessionHas('success');
        $this->assertDatabaseHas('results', ['id' => $result->id, 'status' => 'published']);
        $this->actingAs($studentUser)->get(route('student.results'))->assertOk()->assertSee($course->name)->assertSee('A');

        $this->actingAs($lecturerUser)
            ->get(route('lecturer.attendance', ['course' => $course->id, 'date' => now()->toDateString()]))
            ->assertOk()->assertSee('Mark attendance')->assertSee($student->student_id);
        foreach (['present', 'absent', 'late'] as $offset => $status) {
            Attendance::create([
                'student_id' => $student->id, 'course_id' => $course->id, 'lecturer_id' => $lecturerUser->lecturer->id,
                'date' => now()->subDays($offset + 1)->toDateString(), 'status' => $status, 'marked_by' => 'lecturer',
            ]);
        }
        $stats = $student->getAttendanceStats();
        $this->assertSame(1, $stats['present']);
        $this->assertSame(1, $stats['absent']);
        $this->assertSame(1, $stats['late']);
        $this->assertSame(1, $stats['excused']);
    }

    public function test_attendance_is_limited_to_assigned_courses_and_student_records(): void
    {
        [$studentUser, $lecturerUser, $student, $course] = $this->seedDemo();
        $otherLecturer = \App\Models\Lecturer::where('id', '!=', $lecturerUser->lecturer->id)->firstOrFail();
        $otherCourse = Course::create([
            'university_id' => $student->university_id, 'department_id' => $student->department_id,
            'lecturer_id' => $otherLecturer->id, 'code' => 'OTHER-101', 'name' => 'Other Course',
            'credits' => 3, 'year' => $student->year, 'semester' => $student->semester,
            'type' => 'core', 'hours_per_week' => 3, 'status' => 'active',
        ]);
        $this->actingAs($lecturerUser)->post(route('lecturer.attendance.store'), [
            'course_id' => $otherCourse->id, 'date' => now()->toDateString(),
            'attendance' => [['student_id' => $student->id, 'status' => 'present']],
        ])->assertForbidden();

        $this->actingAs($studentUser)->get(route('student.attendance'))->assertOk()
            ->assertDontSee($otherCourse->name);
    }

    public function test_lecturer_cannot_submit_results_for_another_lecturers_course(): void
    {
        [$studentUser, $lecturerUser, $student, $course] = $this->seedDemo();
        $otherLecturer = \App\Models\Lecturer::where('id', '!=', $lecturerUser->lecturer->id)->firstOrFail();
        $otherCourse = Course::create([
            'university_id' => $student->university_id, 'department_id' => $student->department_id,
            'lecturer_id' => $otherLecturer->id, 'code' => 'OTHER-RESULT', 'name' => 'Other Results Course',
            'credits' => 3, 'year' => $student->year, 'semester' => $student->semester,
            'type' => 'core', 'hours_per_week' => 3, 'status' => 'active',
        ]);
        $this->actingAs($lecturerUser)->post(route('lecturer.gradebook.save', [$otherCourse, 'academic_year' => now()->year . '-' . (now()->year + 1), 'semester' => $student->semester]), [
            'scores' => [$student->id => ['ca' => 30, 'exam' => 50]],
        ])->assertForbidden();
        // The retired quick-entry endpoint writes nothing either.
        $this->post(route('lecturer.results.store'), ['student_id' => $student->id, 'course_id' => $otherCourse->id])->assertStatus(410);
        $this->assertDatabaseMissing('results', ['student_id' => $student->id, 'course_id' => $otherCourse->id]);
    }

    public function test_student_and_lecturer_see_database_backed_filtered_timetable(): void
    {
        [$studentUser, $lecturerUser, $student, $course] = $this->seedDemo();
        Enrollment::create([
            'student_id' => $student->id, 'course_id' => $course->id, 'lecturer_id' => $course->lecturer_id,
            'semester' => $student->semester, 'academic_year' => now()->year . '-' . (now()->year + 1),
            'status' => 'enrolled', 'enrollment_date' => now(),
        ]);
        $entry = Timetable::create([
            'course_id' => $course->id, 'lecturer_id' => $course->lecturer_id, 'department_id' => $student->department_id,
            'year' => $student->year, 'semester' => $student->semester, 'academic_year' => now()->year . '-' . (now()->year + 1),
            'day' => 'Monday', 'start_time' => '09:00', 'end_time' => '11:00', 'venue' => 'LT 1',
        ]);
        Timetable::create([
            'course_id' => $course->id, 'lecturer_id' => $course->lecturer_id, 'department_id' => $student->department_id,
            'year' => $student->year, 'semester' => '2', 'academic_year' => now()->year . '-' . (now()->year + 1),
            'day' => 'Tuesday', 'start_time' => '12:00', 'end_time' => '14:00', 'venue' => 'LT 2',
        ]);
        $this->actingAs($studentUser)->get(route('student.timetable'))->assertOk()->assertSee($course->code)->assertSee('LT 1')->assertDontSee('LT 2');
        $this->actingAs($lecturerUser)->get(route('lecturer.timetable'))->assertOk()->assertSee($course->code)->assertSee('LT 1');
        $this->assertDatabaseHas('timetables', ['id' => $entry->id, 'venue' => 'LT 1']);
    }

    public function test_admin_timetable_rejects_overlapping_course_lecturer_or_venue(): void
    {
        [$studentUser, $lecturerUser, $student, $course] = $this->seedDemo();
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        Timetable::create([
            'course_id' => $course->id, 'lecturer_id' => $course->lecturer_id, 'department_id' => $student->department_id,
            'year' => $student->year, 'semester' => $student->semester, 'academic_year' => now()->year . '-' . (now()->year + 1),
            'day' => 'Monday', 'start_time' => '09:00', 'end_time' => '11:00', 'venue' => 'LT 1',
        ]);
        $this->actingAs($admin)->post(route('universityadmin.timetable.store'), [
            'course_id' => $course->id, 'day' => 'Monday', 'start_time' => '10:00', 'end_time' => '12:00',
            'venue' => 'LT 1', 'academic_year' => now()->year . '-' . (now()->year + 1),
        ])->assertSessionHasErrors('timetable');
        $this->assertSame(1, Timetable::count());
    }

    public function test_parent_registration_link_approval_and_multiple_children_are_secure(): void
    {
        [$studentUser, , $student] = $this->seedDemo();
        $otherStudent = Student::whereKeyNot($student->id)->firstOrFail();
        $this->post(route('register'), [
            'name' => 'New Parent', 'email' => 'new-parent@example.test', 'role' => 'parent',
            'password' => 'password', 'password_confirmation' => 'password', 'phone' => '08000000000',
            'university_id' => $student->university_id, 'privacy_consent' => '1',
        ])->assertRedirect(route('dashboard'));
        $parentUser = User::where('email', 'new-parent@example.test')->firstOrFail();
        $this->assertTrue($parentUser->isParent());
        $this->actingAs($parentUser)->post(route('parent.connect-child.store'), ['student_id' => $student->student_id])
            ->assertRedirect()->assertSessionHas('success');
        $this->post(route('parent.connect-child.store'), ['student_id' => $student->student_id])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame(1, ParentChildLink::where('parent_id', $parentUser->parent->id)->where('student_id', $student->id)->count());
        $link = ParentChildLink::where('parent_id', $parentUser->parent->id)->where('student_id', $student->id)->firstOrFail();
        $this->actingAs($studentUser)->get(route('student.parent-requests'))->assertOk()->assertSee('New Parent');
        $this->post(route('student.parent-requests.approve', $link))->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('parent_child_links', ['id' => $link->id, 'status' => 'approved']);
        // Student consent alone shares nothing: the institution must verify the relationship first.
        $this->actingAs($parentUser)->get(route('parent.children.performance', $student))->assertForbidden();
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $this->actingAs($admin)->post(route('universityadmin.parent-links.verify', $link))->assertRedirect()->assertSessionHas('success');
        $this->assertNotNull($link->fresh()->verified_at);
        $this->actingAs($parentUser)->get(route('parent.dashboard'))->assertOk()->assertSee($student->user->name);
        $this->get(route('parent.children.performance', $otherStudent))->assertForbidden();
        $second = ParentChildLink::create(['parent_id' => $parentUser->parent->id, 'student_id' => $otherStudent->id, 'status' => 'approved', 'requested_at' => now(), 'approved_at' => now(), 'verified_at' => now()]);
        $this->get(route('parent.dashboard'))->assertOk()->assertSee($otherStudent->fresh()->user->name);
        $this->assertSame(2, $parentUser->parent->fresh()->students()->count());
        $this->assertNotNull($second->id);
    }

    public function test_student_can_reject_request_and_cannot_approve_another_students_request(): void
    {
        [$studentUser, , $student] = $this->seedDemo();
        $parent = \App\Models\ParentModel::whereHas('user', fn ($query) => $query->where('email', 'parent@edusync.com'))->firstOrFail();
        $otherStudent = Student::whereKeyNot($student->id)->firstOrFail();
        $link = ParentChildLink::create(['parent_id' => $parent->id, 'student_id' => $otherStudent->id, 'status' => 'pending', 'requested_at' => now()]);
        $this->actingAs($studentUser)->post(route('student.parent-requests.approve', $link))->assertForbidden();
        $ownLink = ParentChildLink::updateOrCreate(['parent_id' => $parent->id, 'student_id' => $student->id], ['status' => 'pending', 'requested_at' => now(), 'approved_at' => null]);
        $this->post(route('student.parent-requests.reject', $ownLink))->assertRedirect();
        $this->assertDatabaseHas('parent_child_links', ['id' => $ownLink->id, 'status' => 'rejected']);
        $this->assertDatabaseMissing('parent_student', ['parent_id' => $parent->id, 'student_id' => $student->id]);
    }

    public function test_users_can_message_and_participate_in_community_with_authorization(): void
    {
        [$studentUser, $lecturerUser, , $course] = $this->seedDemo();

        $this->actingAs($studentUser)->post(route('community.store'), [
            'title' => 'Audit discussion', 'content' => 'Functional workflow post', 'category' => 'academic', 'tags' => 'audit,testing',
        ])->assertRedirect()->assertSessionHas('success');
        $discussion = Discussion::firstOrFail();
        $this->actingAs($lecturerUser)->post(route('community.comments.store', $discussion), ['content' => 'Useful post'])->assertRedirect();
        $this->assertDatabaseHas('comments', ['discussion_id' => $discussion->id, 'content' => 'Useful post']);
        $this->actingAs($lecturerUser)->put(route('community.update', $discussion), [
            'title' => 'Should fail', 'content' => 'Unauthorized', 'category' => 'academic',
        ])->assertForbidden();
        $this->actingAs($studentUser)->put(route('community.update', $discussion), [
            'title' => 'Updated audit discussion', 'content' => 'Updated content', 'category' => 'academic',
        ])->assertRedirect();

        Enrollment::create([
            'student_id' => $studentUser->student->id,
            'course_id' => $course->id,
            'lecturer_id' => $lecturerUser->lecturer->id,
            'semester' => $course->semester,
            'academic_year' => now()->year . '-' . (now()->year + 1),
            'status' => 'enrolled',
            'enrollment_date' => now(),
        ]);

        $this->actingAs($lecturerUser)->post(route('lecturer.messages.send'), [
            'receiver_id' => $studentUser->id, 'subject' => 'Course update', 'content' => 'Please review your work.',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('messages', ['sender_id' => $lecturerUser->id, 'receiver_id' => $studentUser->id]);
    }

    public function test_university_admin_can_create_academic_records_and_announcements(): void
    {
        [$studentUser, , , $course] = $this->seedDemo();
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();
        $university = University::findOrFail($admin->university_id);

        $this->actingAs($admin)->post(route('universityadmin.departments.store'), [
            'name' => 'Audit Department', 'code' => 'AUD', 'description' => 'Audit department',
        ])->assertRedirect()->assertSessionHas('success');
        $department = $university->departments()->where('code', 'AUD')->firstOrFail();
        $this->assertDatabaseHas('departments', ['id' => $department->id]);

        $this->post(route('universityadmin.announcements.store'), [
            'title' => 'Audit announcement', 'content' => 'Important academic update', 'type' => 'academic',
            'target_audience' => 'students', 'priority' => 'normal', 'status' => 'published',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('announcements', ['title' => 'Audit announcement']);
        $this->assertDatabaseHas('notifications', ['user_id' => $studentUser->id, 'title' => 'Audit announcement']);
    }

    public function test_ai_insights_support_empty_data_and_authorization(): void
    {
        [$studentUser] = $this->seedDemo();
        $this->actingAs($studentUser)->get(route('ai-insights.dashboard'))->assertOk();
        $this->get(route('ai-insights.predictions'))->assertOk();
        $this->post(route('ai-insights.generate'))->assertForbidden();
        $this->assertDatabaseCount('ai_insights', 0);
    }

    public function test_parent_can_view_linked_student_and_message_lecturer(): void
    {
        [$studentUser, $lecturerUser, $student, $course] = $this->seedDemo();
        Enrollment::create([
            'student_id' => $student->id, 'course_id' => $course->id, 'lecturer_id' => $course->lecturer_id,
            'semester' => '1', 'academic_year' => now()->year . '-' . (now()->year + 1),
            'status' => 'enrolled', 'enrollment_date' => now(),
        ]);
        $parentUser = User::where('email', 'parent@edusync.com')->firstOrFail();

        $this->actingAs($parentUser)->get(route('parent.children.performance', $student))->assertOk();
        $this->post(route('parent.teacher-communication.send'), [
            'receiver_id' => $lecturerUser->id, 'subject' => 'Student progress', 'content' => 'Please share an update.',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('messages', ['sender_id' => $parentUser->id, 'receiver_id' => $lecturerUser->id]);
    }

    public function test_super_admin_can_manage_university_and_settings(): void
    {
        $this->seedDemo();
        $admin = User::where('email', 'admin@edusync.com')->firstOrFail();

        $this->actingAs($admin)->post(route('superadmin.universities.store'), [
            'name' => 'Audit University', 'code' => 'AUDIT-UNI', 'status' => 'active',
        ])->assertRedirect()->assertSessionHas('success');
        $university = University::where('code', 'AUDIT-UNI')->firstOrFail();
        $this->put(route('superadmin.universities.update', $university), [
            'name' => 'Updated Audit University', 'code' => 'AUDIT-UNI', 'status' => 'active',
        ])->assertRedirect()->assertSessionHas('success');
        $this->post(route('superadmin.settings.update'), ['audit_mode' => 'enabled'])
            ->assertRedirect()->assertSessionHas('success');
        $this->delete(route('superadmin.universities.destroy', $university))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSoftDeleted('universities', ['id' => $university->id]);
    }
}
