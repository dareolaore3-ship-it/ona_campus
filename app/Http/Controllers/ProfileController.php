<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Download a copy of the signed-in user's personal data (JSON).
     */
    public function export(Request $request, \App\Services\Privacy\PersonalDataExporter $exporter)
    {
        $user = $request->user();
        $user->logActivity('personal_data_exported', 'User downloaded a copy of their personal data');

        return response()->json($exporter->export($user), 200, [
            'Content-Disposition' => 'attachment; filename="my-data-' . now()->format('Y-m-d') . '.json"',
            'Cache-Control' => 'no-store',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Accounts that own institutional records (students' results, staff
        // gradebooks, administrators) cannot be self-deleted: hard deletion
        // would cascade and destroy academic records the institution is
        // required to retain. Erasure requests for these go to the institution.
        if (! $user->hasAnyRole([\App\Models\Role::PARENT, \App\Models\Role::COMMUNITY_USER])) {
            return Redirect::route('profile.edit')->withErrors([
                'password' => 'Your account holds institutional records, so it can only be closed by your institution administrator. You can download a copy of your data from this page.',
            ], 'userDeletion');
        }

        $user->logActivity('account_deleted', 'User deleted their own account');

        Auth::logout();

        $user->forceDelete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
