<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    /** Upcoming events for the signed-in member's institution and audience. */
    public function index(Request $request)
    {
        $user = $request->user();

        $events = $user->university_id
            ? Event::published()->upcoming()->forUser($user)->where('university_id', $user->university_id)->orderBy('starts_at')->paginate(20)
            : Event::query()->whereRaw('1 = 0')->paginate(20);

        return view('events.index', compact('events'));
    }

    /** Institution administrator: manage events. */
    public function adminIndex()
    {
        $events = Event::where('university_id', auth()->user()->university_id)
            ->orderByDesc('starts_at')
            ->paginate(20);

        return view('events.admin', ['events' => $events, 'audiences' => Event::AUDIENCES]);
    }

    public function store(Request $request)
    {
        $event = Event::create($this->validated($request) + [
            'university_id' => auth()->user()->university_id,
            'created_by' => auth()->id(),
        ]);
        $this->logActivity('created', "Created event: {$event->title}", Event::class, $event->id);

        return $this->success('Event published.', 'universityadmin.events');
    }

    public function update(Request $request, Event $event)
    {
        $this->authorizeEvent($event);
        $event->update($this->validated($request));
        $this->logActivity('updated', "Updated event: {$event->title}", Event::class, $event->id);

        return $this->success('Event updated.', 'universityadmin.events');
    }

    public function destroy(Event $event)
    {
        $this->authorizeEvent($event);
        $title = $event->title;
        $event->delete();
        $this->logActivity('deleted', "Deleted event: {$title}", Event::class, $event->id);

        return $this->success('Event removed.', 'universityadmin.events');
    }

    private function authorizeEvent(Event $event): void
    {
        abort_unless((int) $event->university_id === (int) auth()->user()->university_id, 404);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:5000',
            'venue' => 'nullable|string|max:200',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'audience' => ['required', Rule::in(array_keys(Event::AUDIENCES))],
            'is_public' => 'sometimes|boolean',
            'status' => ['sometimes', Rule::in(['published', 'draft', 'cancelled'])],
        ]);
        $data['is_public'] = $request->boolean('is_public');
        $data['status'] ??= 'published';

        return $data;
    }
}
