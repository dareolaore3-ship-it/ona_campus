<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_create_view_and_comment_with_tags_omitted(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = User::where('email', 'student@edusync.com')->firstOrFail();

        $this->actingAs($student)->get(route('community.index'))->assertOk();
        $this->actingAs($student)->post(route('community.store'), [
            'title' => 'Community Audit Post', 'content' => 'A useful academic discussion.', 'category' => 'academic',
        ])->assertRedirect();
        $discussion = Discussion::where('title', 'Community Audit Post')->firstOrFail();
        $this->actingAs($student)->get(route('community.show', $discussion))->assertOk()->assertSee('Community Audit Post');
        $this->actingAs($student)->post(route('community.comments.store', $discussion), ['content' => 'Helpful reply'])->assertRedirect();
        $this->assertDatabaseHas('comments', ['discussion_id' => $discussion->id, 'content' => 'Helpful reply']);
    }

    public function test_post_validation_and_ownership_are_enforced(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $owner = User::where('email', 'student@edusync.com')->firstOrFail();
        $other = User::where('email', 'lecturer@edusync.com')->firstOrFail();
        $discussion = Discussion::create(['user_id' => $owner->id, 'university_id' => $owner->university_id, 'title' => 'Owned Post', 'content' => 'Content', 'category' => 'general', 'status' => 'active']);

        $this->actingAs($owner)->post(route('community.store'), ['title' => '', 'content' => '', 'category' => 'invalid'])->assertSessionHasErrors(['title', 'content', 'category']);
        $this->actingAs($other)->put(route('community.update', $discussion), ['title' => 'Changed', 'content' => 'Changed', 'category' => 'general'])->assertForbidden();
        $this->actingAs($other)->delete(route('community.destroy', $discussion))->assertForbidden();
        $comment = Comment::create(['discussion_id' => $discussion->id, 'user_id' => $owner->id, 'content' => 'Owner comment']);
        $this->actingAs($other)->post(route('community.comments.solution', $comment))->assertForbidden();
        $this->get(route('community.show', 999999))->assertNotFound();
    }

    public function test_inactive_discussions_are_not_publicly_viewable_or_commentable(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $owner = User::where('email', 'student@edusync.com')->firstOrFail();
        $discussion = Discussion::create(['user_id' => $owner->id, 'title' => 'Hidden Post', 'content' => 'Hidden', 'category' => 'general', 'status' => 'archived']);
        $this->actingAs($owner)->get(route('community.show', $discussion))->assertNotFound();
        $this->actingAs($owner)->post(route('community.comments.store', $discussion), ['content' => 'Should fail'])->assertNotFound();
    }
}
