<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\University;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Institution administrators manage their own institution's profile, public page and parent-access policy. */
class InstitutionSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.institution.edit', [
            'institution' => $this->institution(),
            'types' => University::TYPES,
            'policies' => University::PARENT_ACCESS_POLICIES,
        ]);
    }

    public function update(Request $request)
    {
        $institution = $this->institution();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => ['required', Rule::in(array_keys(University::TYPES))],
            'tagline' => 'nullable|string|max:160',
            'description' => 'nullable|string|max:5000',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'brand_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'parent_access_policy' => ['required', Rule::in(array_keys(University::PARENT_ACCESS_POLICIES))],
            'public_profile_enabled' => 'sometimes|boolean',
        ]);
        $validated['public_profile_enabled'] = $request->boolean('public_profile_enabled');

        $old = $institution->only(array_keys($validated));
        $institution->update($validated);

        $changed = array_keys(array_diff_assoc(array_map('strval', $validated), array_map('strval', $old)));
        $this->logActivity('institution_settings_updated', 'Updated institution settings: ' . (implode(', ', $changed) ?: 'no changes'), University::class, $institution->id, array_intersect_key($old, array_flip($changed)), array_intersect_key($validated, array_flip($changed)));

        return $this->success('Institution settings saved.', 'universityadmin.institution.edit');
    }

    private function institution(): University
    {
        $institution = auth()->user()->university;
        abort_unless($institution, 404, 'Your account is not linked to an institution.');

        return $institution;
    }
}
