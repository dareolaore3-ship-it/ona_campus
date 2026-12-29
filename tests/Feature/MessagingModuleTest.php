<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lecturer;
use App\Models\Message;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessagingModuleTest extends TestCase
{
    use RefreshDatabase;

    private function setupMessagingData(): array
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $lecturer = Lecturer::where('employee_id', 'EMP-001')->firstOrFail();
        $student = Student::where('department_id', $lecturer->department_id)->firstOrFail();
        $course = Course::create([
            'university_id' => $student->university_id, 'department_id' => $student->department_id,
            'lecturer_id' => $lecturer->id, 'code' => 'MSG 401', 'name' => 'Messaging Course',
            'credits' => 3, 'year' => $student->year, 'semester' => $student->semester,
            'academic_year' => now()->year . '-' . (now()->year + 1), 'type' => 'core', 'hours_per_week' => 3, 'status' => 'active',
        ]);
        Enrollment::create([
            'student_id' => $student->id, 'course_id' => $course->id, 'lecturer_id' => $lecturer->id,
            'semester' => $course->semester, 'academic_year' => $course->academic_year,
            'status' => 'enrolled', 'enrollment_date' => now(),
        ]);
        return [$lecturer, $student, $course];
    }

    public function test_lecturer_can_message_authorized_student_and_messages_persist(): void
    {
        [$lecturer, $student] = $this->setupMessagingData();
        $this->actingAs($lecturer->user)->post(route('lecturer.messages.send'), [
            'receiver_id' => $student->user_id, 'subject' => 'Course update', 'content' => 'Please review the course notice.',
        ])->assertRedirect();
        $this->assertDatabaseHas('messages', ['sender_id' => $lecturer->user_id, 'receiver_id' => $student->user_id, 'content' => 'Please review the course notice.']);
        $this->actingAs($lecturer->user)->get(route('lecturer.messages'))->assertOk()->assertSee('Please review the course notice.');
    }

    public function test_lecturer_cannot_message_unrelated_or_cross_university_users(): void
    {
        [$lecturer] = $this->setupMessagingData();
        $other = User::factory()->create(['university_id' => $lecturer->university_id]);
        $this->actingAs($lecturer->user)->post(route('lecturer.messages.send'), ['receiver_id' => $other->id, 'content' => 'Unauthorized'])->assertForbidden();
        $otherUniversityUser = User::factory()->create(['university_id' => null]);
        $this->actingAs($lecturer->user)->post(route('lecturer.messages.send'), ['receiver_id' => $otherUniversityUser->id, 'content' => 'Cross university'])->assertForbidden();
        $this->actingAs($lecturer->user)->post(route('lecturer.messages.send'), ['receiver_id' => 999999, 'content' => 'Invalid'])->assertSessionHasErrors('receiver_id');
        $this->actingAs($lecturer->user)->post(route('lecturer.messages.send'), ['receiver_id' => $lecturer->user_id, 'content' => ''])->assertSessionHasErrors('content');
    }
}
