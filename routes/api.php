<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware(['auth'])->group(function () {
    Route::get('/notifications', function () {
        return auth()->user()->notifications()
            ->latest()
            ->limit(10)
            ->get();
    });

    Route::get('/search', function (Request $request) {
        $query = $request->get('q', '');
        $results = [];
        $user = $request->user();

        if (strlen($query) >= 2) {
            $scopeToUniversity = function ($builder) use ($user): void {
                if ($user->university_id === null) {
                    $builder->whereRaw('1 = 0');
                    return;
                }

                $builder->where('university_id', $user->university_id);
            };

            $students = \App\Models\User::byRole('student')
                ->where('name', 'like', "%{$query}%")
                ->when(! $user->isSuperAdmin(), $scopeToUniversity)
                ->limit(5)
                ->get(['id', 'name']);

            $courses = \App\Models\Course::where('name', 'like', "%{$query}%")
                ->when(! $user->isSuperAdmin(), $scopeToUniversity)
                ->limit(5)
                ->get(['id', 'name', 'code']);

            $discussions = \App\Models\Discussion::where('title', 'like', "%{$query}%")
                ->when(! $user->isSuperAdmin(), fn ($builder) => $builder->whereHas('user', function ($userQuery) use ($user): void {
                    if ($user->university_id === null) {
                        $userQuery->whereRaw('1 = 0');
                        return;
                    }

                    $userQuery->where('university_id', $user->university_id);
                }))
                ->limit(5)
                ->get(['id', 'title']);

            $results = compact('students', 'courses', 'discussions');
        }

        return response()->json($results);
    });
});
