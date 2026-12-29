<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use App\Models\Student;
use App\Models\ParentModel;
use App\Models\Lecturer;
use App\Models\University;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        $roles = Role::active()->whereIn('slug', [Role::PARENT, Role::COMMUNITY_USER])->get();
        $universities = University::active()->orderBy('name')->get(['id', 'name', 'type']);
        return view('auth.register', compact('roles', 'universities'));
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => 'required|in:' . Role::PARENT . ',' . Role::COMMUNITY_USER,
            'university_id' => ['required_if:role,parent', 'nullable', Rule::exists('universities', 'id')->where('status', 'active')->whereNull('deleted_at')],
            'privacy_consent' => 'accepted',
            'phone' => 'nullable|string|max:20',
            'gender' => 'nullable|in:male,female,other',
            'date_of_birth' => 'nullable|date|before:today',
            
            // Parent specific fields
            'occupation' => 'nullable|string|max:255',
            'relationship' => 'nullable|in:father,mother,guardian',
            'emergency_contact' => 'nullable|string|max:20',
        ]);

        $roleSlug = $request->input('role');

        $user = DB::transaction(function () use ($request, $roleSlug) {
            $role = Role::firstOrCreate(
                ['slug' => $roleSlug],
                ['name' => ucfirst($roleSlug), 'is_active' => true]
            );

            $user = User::create([
                'role_id' => $role->id,
                // Community members may optionally join an institution; parents must.
                'university_id' => $request->university_id ?: null,
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
                'gender' => $request->gender,
                'date_of_birth' => $request->date_of_birth,
            ]);
            $user->forceFill(['privacy_accepted_at' => now()])->save();

            if ($roleSlug === Role::PARENT) {
                ParentModel::create([
                    'user_id' => $user->id,
                    'parent_id' => $this->nextIdentifier('PAR', ParentModel::class, 'parent_id'),
                    'occupation' => $request->occupation,
                    'relationship' => $request->relationship ?? 'guardian',
                    'emergency_contact' => $request->emergency_contact,
                ]);
            }

            // Log activity
            $user->logActivity('registered', 'New user registered');

            return $user;
        });

        Auth::login($user);
        request()->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function showLecturerRegistration()
    {
        abort(403, 'Lecturer accounts are created by university administrators.');
    }

    public function registerLecturer(Request $request)
    {
        abort(403, 'Lecturer accounts are created by university administrators.');
    }

    private function nextIdentifier(string $prefix, string $model, string $column): string
    {
        $year = now()->year;
        $number = $model::where($column, 'like', $prefix . '-' . $year . '-%')->count() + 1;
        do {
            $identifier = sprintf('%s-%d-%06d', $prefix, $year, $number++);
        } while ($model::where($column, $identifier)->exists());
        return $identifier;
    }
}
