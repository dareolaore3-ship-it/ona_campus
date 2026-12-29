<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Discussion;
use App\Models\Reaction;
use App\Models\Role;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class CommunityReactionsTest extends TestCase
{
    use BuildsInstitutions, RefreshDatabase;

    private function thread(): array
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $discussion = Discussion::withoutGlobalScopes()->create(['user_id' => $a['student']->user_id, 'university_id' => $a['institution']->id, 'title' => 'Exam timetable question', 'content' => 'When is CSC 301?', 'category' => 'academic', 'status' => 'active']);
        $comment = Comment::create(['discussion_id' => $discussion->id, 'user_id' => $a['lecturer']->user_id, 'content' => 'Check the faculty board.']);

        return [$a, $b, $discussion, $comment];
    }

    private function toggle(array $payload, bool $json = true)
    {
        return $json ? $this->postJson(route('community.reactions.toggle'), $payload) : $this->post(route('community.reactions.toggle'), $payload);
    }

    public function test_toggle_on_and_off_persists_and_returns_counts_and_own_state(): void
    {
        [$a, , $discussion, $comment] = $this->thread();
        $this->actingAs($a['student']->user);
        $this->toggle(['type' => 'like', 'reactable_type' => 'discussion', 'reactable_id' => $discussion->id])
            ->assertOk()->assertJson(['added' => true, 'count' => 1, 'mine' => ['like']]);
        $this->assertDatabaseHas('reactions', ['reactable_id' => $discussion->id, 'reactable_type' => Discussion::class, 'user_id' => $a['student']->user_id, 'type' => 'like']);

        // A second type is independent; toggling the first again removes only it.
        $this->toggle(['type' => 'helpful', 'reactable_type' => 'discussion', 'reactable_id' => $discussion->id])->assertJson(['added' => true]);
        $this->toggle(['type' => 'like', 'reactable_type' => 'discussion', 'reactable_id' => $discussion->id])
            ->assertJson(['added' => false, 'count' => 0, 'counts' => ['like' => 0, 'helpful' => 1, 'celebrate' => 0], 'mine' => ['helpful']]);
        $this->assertSame(1, Reaction::count());

        // Without JavaScript the form posts and returns to the reply.
        $this->toggle(['type' => 'celebrate', 'reactable_type' => 'comment', 'reactable_id' => $comment->id], false)
            ->assertRedirect(route('community.show', $discussion) . '#comment-' . $comment->id);
        $this->assertDatabaseHas('reactions', ['reactable_id' => $comment->id, 'reactable_type' => Comment::class, 'type' => 'celebrate']);
    }

    public function test_counts_from_several_people_render_with_pressed_state(): void
    {
        [$a, , $discussion, $comment] = $this->thread();
        $other = $this->makeUser(Role::STUDENT, $a['institution']);
        foreach ([$a['student']->user, $other, $a['lecturer']->user] as $u) {
            $this->actingAs($u)->toggle(['type' => 'like', 'reactable_type' => 'comment', 'reactable_id' => $comment->id])->assertOk();
        }
        $this->actingAs($other)->toggle(['type' => 'helpful', 'reactable_type' => 'comment', 'reactable_id' => $comment->id])
            ->assertJson(['counts' => ['like' => 3, 'helpful' => 1, 'celebrate' => 0]]);

        $page = $this->actingAs($a['student']->user)->get(route('community.show', $discussion))->assertOk();
        $page->assertSee('Like (you reacted), 3 reactions', false)->assertSee('Helpful, 1 reaction', false)->assertSee('aria-pressed="true"', false);
        $page->assertDontSee('👍');
    }

    public function test_duplicates_are_prevented_by_the_database(): void
    {
        [$a, , $discussion] = $this->thread();
        Reaction::create(['reactable_id' => $discussion->id, 'reactable_type' => Discussion::class, 'user_id' => $a['student']->user_id, 'type' => 'like']);
        $this->expectException(UniqueConstraintViolationException::class);
        Reaction::create(['reactable_id' => $discussion->id, 'reactable_type' => Discussion::class, 'user_id' => $a['student']->user_id, 'type' => 'like']);
    }

    public function test_other_institutions_unknown_types_and_guests_are_refused(): void
    {
        [, $b, $discussion, $comment] = $this->thread();
        $this->actingAs($b['student']->user);
        $this->toggle(['type' => 'like', 'reactable_type' => 'discussion', 'reactable_id' => $discussion->id])->assertNotFound();
        $this->toggle(['type' => 'like', 'reactable_type' => 'comment', 'reactable_id' => $comment->id])->assertNotFound();
        $this->toggle(['type' => 'angry', 'reactable_type' => 'discussion', 'reactable_id' => $discussion->id])->assertUnprocessable();
        $this->assertSame(0, Reaction::count());

        auth()->logout();
        $this->post(route('community.reactions.toggle'), ['type' => 'like', 'reactable_type' => 'discussion', 'reactable_id' => $discussion->id])->assertRedirect(route('login'));
    }

    public function test_replies_to_replies_are_stored_and_shown_in_the_thread(): void
    {
        [$a, , $discussion, $comment] = $this->thread();
        $this->actingAs($a['student']->user)->post(route('community.comments.store', $discussion), ['content' => 'Which board?', 'parent_id' => $comment->id])->assertRedirect();
        $reply = Comment::where('parent_id', $comment->id)->firstOrFail();
        $this->actingAs($a['lecturer']->user)->post(route('community.comments.store', $discussion), ['content' => 'The one by the library.', 'parent_id' => $reply->id])->assertRedirect();
        $this->assertDatabaseHas('comments', ['parent_id' => $reply->id, 'content' => 'The one by the library.']);

        $this->actingAs($a['student']->user)->get(route('community.show', $discussion))->assertOk()
            ->assertSeeInOrder(['Check the faculty board.', 'Which board?', 'The one by the library.'])
            ->assertSee('in reply to ' . $a['student']->user->name);
    }
}
