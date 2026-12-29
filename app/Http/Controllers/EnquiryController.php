<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Inbox for contact-form enquiries: platform-wide for super admins, own institution for institution admins. */
class EnquiryController extends Controller
{
    public function index(Request $request)
    {
        $enquiries = $this->scoped($request)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('enquiries.index', [
            'enquiries' => $enquiries,
            'statuses' => Enquiry::STATUSES,
            'statusRoute' => $request->user()->isSuperAdmin() ? 'superadmin.enquiries.status' : 'universityadmin.enquiries.status',
            'indexRoute' => $request->user()->isSuperAdmin() ? 'superadmin.enquiries' : 'universityadmin.enquiries',
        ]);
    }

    public function updateStatus(Request $request, Enquiry $enquiry)
    {
        abort_unless($this->scoped($request)->whereKey($enquiry->id)->exists(), 404);

        $validated = $request->validate(['status' => ['required', Rule::in(array_keys(Enquiry::STATUSES))]]);
        $enquiry->update([
            'status' => $validated['status'],
            'responded_at' => $validated['status'] === 'new' ? null : ($enquiry->responded_at ?? now()),
        ]);
        $this->logActivity('enquiry_status_changed', "Enquiry #{$enquiry->id} marked {$validated['status']}", Enquiry::class, $enquiry->id);

        return back()->with('success', 'Enquiry updated.');
    }

    private function scoped(Request $request)
    {
        $user = $request->user();

        return $user->isSuperAdmin()
            ? Enquiry::query()->whereNull('university_id')
            : Enquiry::query()->where('university_id', $user->university_id ?? 0);
    }
}
