<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Discussion;
use App\Models\Comment;
use App\Models\Reaction;
use App\Models\Notification;
use Illuminate\Http\Request;

class CommunityController extends Controller
{
    public function index(Request $request)
    {
        $query = Discussion::active()->visibleTo($request->user())->with(['user', 'comments']);

        if ($request->filled('category')) {
            $query->byCategory($request->category);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        if ($request->filled('sort')) {
            match($request->sort) {
                'popular' => $query->orderByDesc('views'),
                'most_replied' => $query->orderByDesc('replies_count'),
                default => $query->latest(),
            };
        } else {
            $query->latest();
        }

        $discussions = $query->paginate(15)->withQueryString();
        $pinnedDiscussions = Discussion::pinned()->active()->visibleTo($request->user())->with('user')->get();
        $categories = ['general', 'academic', 'administrative', 'social', 'career', 'help'];
        $popularTags = Discussion::getPopularTags($request->user());

        return view('community.index', compact('discussions', 'pinnedDiscussions', 'categories', 'popularTags'));
    }

    public function show(Discussion $discussion)
    {
        $this->ensureVisible($discussion);
        abort_unless($discussion->status === 'active', 404);
        $discussion->incrementViews();
        $discussion->load(['user', 'comments.user']);
        // Threads: each top-level reply with every reply beneath it (any depth) in order.
        $byParent = $discussion->comments->groupBy(fn ($c) => (int) $c->parent_id);
        $threads = $discussion->comments->whereNull('parent_id')->sortBy('id')->values()->map(function (Comment $top) use ($byParent) {
            $descendants = collect();
            $stack = [$top->id];
            while ($stack) {
                $id = array_shift($stack);
                foreach ($byParent->get($id, collect()) as $child) {
                    $descendants->push($child);
                    $stack[] = $child->id;
                }
            }

            return ['comment' => $top, 'replies' => $descendants->sortBy('id')->values()];
        });
        $me = auth()->id();
        $reactions = [
            'discussion' => Reaction::summaryFor($discussion->getMorphClass(), [$discussion->id], $me)[$discussion->id],
            'comments' => Reaction::summaryFor((new Comment)->getMorphClass(), $discussion->comments->pluck('id')->all(), $me),
        ];

        $relatedDiscussions = Discussion::active()
            ->visibleTo(auth()->user())
            ->where('id', '!=', $discussion->id)
            ->where('category', $discussion->category)
            ->latest()
            ->limit(5)
            ->get();

        return view('community.show', compact('discussion', 'relatedDiscussions', 'threads', 'reactions'));
    }

    public function create()
    {
        $categories = ['general', 'academic', 'administrative', 'social', 'career', 'help'];
        return view('community.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|max:20000',
            'category' => 'required|in:general,academic,administrative,social,career,help',
            'tags' => 'nullable|string',
        ]);

        $tags = !empty($validated['tags']) ? array_map('trim', explode(',', $validated['tags'])) : null;

        $discussion = Discussion::create([
            'user_id' => auth()->id(),
            'university_id' => auth()->user()->university_id,
            'title' => $validated['title'],
            'content' => $validated['content'],
            'category' => $validated['category'],
            'tags' => $tags,
            'status' => 'active',
        ]);

        $this->logActivity('created', 'Created discussion: ' . $discussion->title, Discussion::class, $discussion->id);

        return redirect()->route('community.show', $discussion)
            ->with('success', 'Discussion created successfully!');
    }

    public function storeComment(Request $request, Discussion $discussion)
    {
        $this->ensureVisible($discussion);
        abort_unless($discussion->status === 'active', 404);
        $validated = $request->validate([
            'content' => 'required|string|max:10000',
            'parent_id' => 'nullable|exists:comments,id',
        ]);

        if (!empty($validated['parent_id']) && !Comment::whereKey($validated['parent_id'])
            ->where('discussion_id', $discussion->id)
            ->exists()) {
            abort(422, 'The selected parent comment is invalid.');
        }

        $comment = Comment::create([
            'discussion_id' => $discussion->id,
            'user_id' => auth()->id(),
            'parent_id' => $validated['parent_id'] ?? null,
            'content' => $validated['content'],
        ]);

        $discussion->updateReplyCount();

        // Notify discussion author
        if ($discussion->user_id !== auth()->id()) {
            Notification::sendToUser($discussion->user_id,
                'New Reply on Your Discussion',
                auth()->user()->name . ' replied to "' . $discussion->title . '"',
                [
                    'type' => 'info',
                    'action_url' => route('community.show', $discussion) . '#comment-' . $comment->id,
                ]
            );
        }

        return redirect()->to(route('community.show', $discussion) . '#comment-' . $comment->id)
            ->with('success', 'Comment posted successfully!');
    }

    public function toggleReaction(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', \Illuminate\Validation\Rule::in(array_keys(Reaction::TYPES))],
            'reactable_type' => 'required|in:discussion,comment',
            'reactable_id' => 'required|integer',
        ]);

        // Only active discussions the user can see (their own institution); anything else is not found.
        $user = $request->user();
        $model = $validated['reactable_type'] === 'discussion'
            ? Discussion::active()->visibleTo($user)->findOrFail($validated['reactable_id'])
            : Comment::whereHas('discussion', fn ($query) => $query->active()->visibleTo($user))->findOrFail($validated['reactable_id']);

        $added = Reaction::toggleReaction($validated['type'], $model, $user->id);
        $summary = Reaction::summaryFor($model->getMorphClass(), [$model->id], $user->id)[$model->id];

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'added' => $added,
                'type' => $validated['type'],
                'count' => $summary['counts'][$validated['type']],
                'counts' => $summary['counts'],
                'mine' => $summary['mine'],
            ]);
        }

        $discussionId = $model instanceof Discussion ? $model->id : $model->discussion_id;
        $anchor = $model instanceof Comment ? '#comment-' . $model->id : '#d-title';

        return redirect()->to(route('community.show', $discussionId) . $anchor);
    }

    public function markAsSolution(Comment $comment)
    {
        $discussion = $comment->discussion;

        // Only discussion author can mark solution
        if (! $discussion || $discussion->user_id !== auth()->id()) {
            abort(403);
        }

        // Unmark previous solution
        Comment::where('discussion_id', $discussion->id)
            ->where('is_solution', true)
            ->update(['is_solution' => false]);

        $comment->markAsSolution();

        // Notify comment author
        Notification::sendToUser($comment->user_id,
            'Your reply was marked as solution!',
            'Your reply on "' . $discussion->title . '" was marked as the solution.',
            ['type' => 'success']
        );

        return $this->success('Solution marked successfully.');
    }

    public function myDiscussions()
    {
        $discussions = Discussion::where('user_id', auth()->id())
            ->with(['comments'])
            ->latest()
            ->paginate(15);

        return view('community.my-discussions', compact('discussions'));
    }

    public function edit(Discussion $discussion)
    {
        $this->authorizeModeration($discussion);

        $categories = ['general', 'academic', 'administrative', 'social', 'career', 'help'];
        return view('community.edit', compact('discussion', 'categories'));
    }

    public function update(Request $request, Discussion $discussion)
    {
        $this->authorizeModeration($discussion);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|max:20000',
            'category' => 'required|in:general,academic,administrative,social,career,help',
            'tags' => 'nullable|string',
        ]);

        $tags = !empty($validated['tags']) ? array_map('trim', explode(',', $validated['tags'])) : null;

        $discussion->update([
            'title' => $validated['title'],
            'content' => $validated['content'],
            'category' => $validated['category'],
            'tags' => $tags,
        ]);

        return redirect()->route('community.show', $discussion)
            ->with('success', 'Discussion updated successfully!');
    }

    public function destroy(Discussion $discussion)
    {
        $this->authorizeModeration($discussion);

        $discussion->delete();

        return redirect()->route('community.index')
            ->with('success', 'Discussion deleted successfully!');
    }

    private function ensureVisible(Discussion $discussion): void
    {
        $user = auth()->user();
        abort_unless(Discussion::whereKey($discussion->id)->visibleTo($user)->exists(), 404);
    }

    /**
     * Authors may manage their own posts; institution administrators may
     * moderate posts in their own institution only (previously any
     * institution administrator could edit or delete any institution's posts).
     */
    private function authorizeModeration(Discussion $discussion): void
    {
        $user = auth()->user();
        $this->ensureVisible($discussion);

        $isAuthor = $discussion->user_id === $user->id;
        $isOwnInstitutionAdmin = $user->isUniversityAdmin()
            && $user->university_id !== null
            && (int) $discussion->university_id === (int) $user->university_id;

        abort_unless($isAuthor || $isOwnInstitutionAdmin || $user->isSuperAdmin(), 403);
    }
}
