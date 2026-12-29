<?php

namespace App\Http\Controllers\Campus;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ParentChildLink;
use App\Models\Role;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Notifications\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Support enquiries from students, parents and staff to their institution.
 * Requesters see only their own tickets; the institution's administrators,
 * registrar and bursar answer them.
 */
class SupportController extends Controller
{
    use ActsForInstitution;

    private const DESK_ROLES = [Role::UNIVERSITY_ADMIN, Role::REGISTRAR, Role::BURSAR];

    public function __construct(private readonly Notifier $notifier)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $desk = $this->isDesk($user);
        $status = $request->input('status');
        $tickets = SupportTicket::with(['user', 'student.user'])
            ->when(! $desk, fn ($q) => $q->where('user_id', $user->id))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('updated_at')->paginate(25)->withQueryString();
        $children = $user->parent ? $user->parent->students()->with('user')->get() : collect();

        return view('campus.support.index', compact('tickets', 'desk', 'status', 'children'));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(SupportTicket::CATEGORIES))],
            'subject' => 'required|string|max:200',
            'body' => 'required|string|max:5000',
            'student_id' => 'nullable|integer',
        ]);
        $studentId = $user->student?->id;
        if ($user->parent && ! empty($data['student_id'])) {
            $allowed = ParentChildLink::where('parent_id', $user->parent->id)->active()->where('student_id', $data['student_id'])->exists();
            if (! $allowed) {
                throw ValidationException::withMessages(['student_id' => 'Choose one of your verified children.']);
            }
            $studentId = (int) $data['student_id'];
        }

        $ticket = DB::transaction(function () use ($user, $data, $studentId) {
            $ticket = SupportTicket::create([
                'user_id' => $user->id, 'student_id' => $studentId, 'reference' => $this->nextReference(),
                'category' => $data['category'], 'subject' => $data['subject'], 'status' => 'open',
            ]);
            $ticket->messages()->create(['user_id' => $user->id, 'body' => $data['body'], 'from_staff' => false]);

            return $ticket;
        });
        $deskIds = User::where('university_id', $user->university_id)->where('is_active', true)->whereHas('role', fn ($r) => $r->whereIn('slug', self::DESK_ROLES))->pluck('id');
        $this->notifier->sendMany($deskIds, 'support', "New enquiry {$ticket->reference}", "{$user->name}: {$ticket->subject}", ['url' => route('support.show', $ticket), 'dedupe_key' => "support-new:{$ticket->id}"]);

        return redirect()->route('support.show', $ticket)->with('success', "Enquiry {$ticket->reference} sent. You will be notified when the institution replies.");
    }

    public function show(Request $request, SupportTicket $ticket)
    {
        $this->authorizeTicket($request->user(), $ticket);

        return view('campus.support.show', ['ticket' => $ticket->load(['messages.user', 'user', 'student.user']), 'desk' => $this->isDesk($request->user())]);
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        $user = $request->user();
        $this->authorizeTicket($user, $ticket);
        abort_if($ticket->status === 'closed', 422, 'This enquiry is closed.');
        $data = $request->validate(['body' => 'required|string|max:5000']);
        $fromStaff = $this->isDesk($user) && $ticket->user_id !== $user->id;
        $ticket->messages()->create(['user_id' => $user->id, 'body' => $data['body'], 'from_staff' => $fromStaff]);
        $ticket->update(['status' => $fromStaff ? 'answered' : 'open', 'assigned_to' => $fromStaff ? $user->id : $ticket->assigned_to]);
        if ($fromStaff) {
            $this->notifier->send($ticket->user_id, 'support', "Reply to {$ticket->reference}", "The institution replied to \"{$ticket->subject}\".", ['url' => route('support.show', $ticket)]);
        } elseif ($ticket->assigned_to) {
            $this->notifier->send($ticket->assigned_to, 'support', "New message on {$ticket->reference}", $ticket->subject, ['url' => route('support.show', $ticket)]);
        }

        return back()->with('success', 'Message sent.');
    }

    public function close(Request $request, SupportTicket $ticket)
    {
        $this->authorizeTicket($request->user(), $ticket);
        $ticket->update(['status' => 'closed', 'closed_at' => now()]);
        ActivityLog::log('support.closed', "Enquiry {$ticket->reference} closed", ['entity_type' => SupportTicket::class, 'entity_id' => $ticket->id]);

        return back()->with('success', 'Enquiry closed.');
    }

    private function isDesk(User $user): bool
    {
        return in_array($user->role?->slug, self::DESK_ROLES, true);
    }

    private function authorizeTicket(User $user, SupportTicket $ticket): void
    {
        // Tenant scope already hides other institutions' tickets (404); requesters only see their own.
        abort_unless($this->isDesk($user) || $ticket->user_id === $user->id, 404);
    }

    private function nextReference(): string
    {
        $count = SupportTicket::whereYear('created_at', now()->year)->count() + 1;
        do {
            $ref = 'SUP-' . now()->format('y') . '-' . str_pad((string) $count++, 5, '0', STR_PAD_LEFT);
        } while (SupportTicket::where('reference', $ref)->exists());

        return $ref;
    }
}
