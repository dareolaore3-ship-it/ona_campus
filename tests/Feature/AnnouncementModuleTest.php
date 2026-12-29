<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_only_receive_published_announcements_from_their_university(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = User::where('email', 'student@edusync.com')->firstOrFail();
        $otherUniversity = University::create(['name' => 'Other University', 'code' => 'OTHER-UNI', 'status' => 'active']);

        $announcementDefaults = ['user_id' => $student->id, 'title' => 'Announcement', 'content' => 'Content', 'type' => 'general', 'target_audience' => 'students', 'priority' => 'normal', 'status' => 'published'];
        Announcement::create([...$announcementDefaults, 'university_id' => $student->university_id, 'title' => 'Visible announcement']);
        Announcement::create([...$announcementDefaults, 'university_id' => $otherUniversity->id, 'title' => 'Foreign announcement']);
        Announcement::create([...$announcementDefaults, 'university_id' => $student->university_id, 'status' => 'draft', 'title' => 'Draft announcement']);

        $visibleIds = Announcement::published()->forUniversity($student->university_id)->byAudience('students')->pluck('id');
        $this->assertTrue($visibleIds->contains(Announcement::where('title', 'Visible announcement')->value('id')));
        $this->assertFalse($visibleIds->contains(Announcement::where('title', 'Foreign announcement')->value('id')));
        $this->assertFalse($visibleIds->contains(Announcement::where('title', 'Draft announcement')->value('id')));
    }

    public function test_draft_announcements_do_not_notify_and_invalid_expiry_is_rejected(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'university@edusync.com')->firstOrFail();

        $this->actingAs($admin)->post(route('universityadmin.announcements.store'), [
            'title' => 'Draft announcement', 'content' => 'Draft content', 'type' => 'general',
            'target_audience' => 'students', 'priority' => 'normal', 'status' => 'draft',
        ])->assertRedirect();

        $this->assertDatabaseMissing('notifications', ['title' => 'Draft announcement']);

        $this->actingAs($admin)->post(route('universityadmin.announcements.store'), [
            'title' => 'Invalid dates', 'content' => 'Content', 'type' => 'general',
            'target_audience' => 'students', 'priority' => 'normal', 'status' => 'published',
            'publish_at' => '2026-08-10 12:00:00', 'expires_at' => '2026-08-09 12:00:00',
        ])->assertSessionHasErrors('expires_at');
    }
}
