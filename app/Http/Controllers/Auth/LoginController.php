<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (auth()->check()) {
            return redirect(RouteServiceProvider::HOME);
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->merge(['identifier' => $request->input('identifier', $request->input('email'))]);
        $request->validate([
            'identifier' => 'required|string|max:255',
            'password' => 'required|string',
            'remember' => 'boolean',
        ]);

        $identifier = $request->string('identifier')->toString();
        $remember = $request->boolean('remember', false);
        $throttleKey = 'login:' . mb_strtolower($identifier) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'identifier' => 'Too many login attempts. Please try again later.',
            ]);
        }

        $matches = User::where('email', $identifier)
            ->orWhereHas('student', fn ($query) => $query->where('student_id', $identifier))
            ->orWhereHas('lecturer', fn ($query) => $query->where('employee_id', $identifier))
            ->orWhereHas('parent', fn ($query) => $query->where('parent_id', $identifier))
            ->get();

        $user = $matches->count() === 1 ? $matches->first() : null;

        if ($user && Hash::check($request->input('password'), $user->password)) {
            RateLimiter::clear($throttleKey);
            Auth::login($user, $remember);
            $request->session()->regenerate();

            // Check if user is active
            if (!$user->is_active || !$user->role?->is_active) {
                Auth::logout();
                throw ValidationException::withMessages([
                    'identifier' => 'Your account has been deactivated. Please contact support.',
                ]);
            }

            // Log the login activity
            $user->logActivity('login', 'User logged in');

            // Redirect based on role
            return redirect()->route($user->dashboardRouteName());
        }

        RateLimiter::hit($throttleKey, 60);

        throw ValidationException::withMessages([
            'identifier' => 'The email, account ID, or password provided is incorrect.',
        ]);
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        
        if ($user) {
            $user->logActivity('logout', 'User logged out');
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function getRedirectUrl($user): string
    {
        return route($user->dashboardRouteName());
    }
}
