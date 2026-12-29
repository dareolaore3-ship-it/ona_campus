<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\NotificationPreference;
use Illuminate\Http\Request;

class NotificationCenterController extends Controller
{
    public function index(Request $request)
    {
        $notifications = auth()->user()->notifications()
            ->when($request->input('filter') === 'unread', fn ($q) => $q->where('is_read', false))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->latest()->paginate(25)->withQueryString();

        return view('notifications.index', ['notifications' => $notifications, 'categories' => NotificationPreference::CATEGORIES]);
    }

    public function open(Notification $notification)
    {
        abort_unless($notification->user_id === auth()->id(), 404);
        $notification->markAsRead();
        $url = $notification->action_url;
        // Only follow same-site links stored on a notification.
        if (! $url || (str_starts_with($url, 'http') && ! str_starts_with($url, url('/')))) {
            $url = route('notifications.index');
        }

        return redirect($url);
    }

    public function markAllRead()
    {
        auth()->user()->notifications()->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function preferences()
    {
        $prefs = NotificationPreference::where('user_id', auth()->id())->get()->keyBy('category');

        return view('notifications.preferences', ['categories' => NotificationPreference::CATEGORIES, 'prefs' => $prefs, 'mailReady' => ! in_array(config('mail.default'), ['log', 'array'], true)]);
    }

    public function updatePreferences(Request $request)
    {
        $request->validate(['prefs' => 'array']);
        foreach (array_keys(NotificationPreference::CATEGORIES) as $category) {
            NotificationPreference::updateOrCreate(
                ['user_id' => auth()->id(), 'category' => $category],
                ['in_app' => (bool) $request->input("prefs.{$category}.in_app"), 'email' => (bool) $request->input("prefs.{$category}.email")]
            );
        }

        return back()->with('success', 'Notification preferences saved.');
    }
}
