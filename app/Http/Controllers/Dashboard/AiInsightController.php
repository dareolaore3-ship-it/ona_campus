<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AiInsight;
use App\Models\Student;
use Illuminate\Http\Request;

class AiInsightController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeModuleAccess();
        $query = AiInsight::with(['user', 'student.user']);

        if (auth()->user()->isStudent()) {
            $student = auth()->user()->student;
            if ($student) {
                $query->where('student_id', $student->id);
            }
        } elseif (auth()->user()->isParent()) {
            $parent = auth()->user()->parent;
            if ($parent) {
                $query->whereIn('student_id', $parent->students->pluck('id'));
            }
        } elseif (auth()->user()->isUniversityAdmin()) {
            $universityId = auth()->user()->university_id;
            $query->whereHas('student', function ($q) use ($universityId) {
                $q->where('university_id', $universityId);
            });
        } else {
            abort(403);
        }

        if ($request->filled('category')) {
            $query->byCategory($request->category);
        }

        if ($request->filled('severity')) {
            $query->bySeverity($request->severity);
        }

        if ($request->filled('status') && $request->status === 'unread') {
            $query->unread();
        }

        $insights = $query->latest()->paginate(20)->withQueryString();

        $categories = ['performance', 'attendance', 'engagement', 'risk', 'recommendation', 'prediction'];

        // Mark insights as read
        if ($request->has('mark_read')) {
            $query->unread()->update(['is_read' => true]);
            return redirect()->back()->with('success', 'All insights marked as read.');
        }

        return view('ai-insights.index', compact('insights', 'categories'));
    }

    public function show(AiInsight $insight)
    {
        $this->authorizeModuleAccess();
        $this->authorizeInsight($insight);

        $insight->markAsRead();
        $insight->load(['user', 'student.user']);

        return view('ai-insights.show', compact('insight'));
    }

    public function markAsActioned(AiInsight $insight)
    {
        $this->authorizeModuleAccess();
        $this->authorizeInsight($insight);

        $insight->markAsActioned();

        return $this->success('Insight marked as actioned.');
    }

    public function dashboard()
    {
        $this->authorizeModuleAccess();
        $user = auth()->user();

        // Get insights based on role
        $insights = collect();
        $students = collect();

        if ($user->isSuperAdmin()) {
            $insights = AiInsight::highPriority()
                ->unread()
                ->with(['user', 'student.user'])
                ->recent(10)
                ->get();
        } elseif ($user->isUniversityAdmin()) {
            $insights = AiInsight::whereHas('student', function ($q) use ($user) {
                    $q->where('university_id', $user->university_id);
                })
                ->highPriority()
                ->unread()
                ->with(['user', 'student.user'])
                ->recent(10)
                ->get();

            $students = Student::where('university_id', $user->university_id)
                ->active()
                ->with('user')
                ->get();
        } elseif ($user->isStudent() && $user->student) {
            $insights = AiInsight::where('student_id', $user->student->id)
                ->with('student')
                ->recent(10)
                ->get();

            $students = collect([$user->student]);
        } elseif ($user->isParent() && $user->parent) {
            $studentIds = $user->parent->students()
                ->where('students.university_id', $user->university_id)
                ->pluck('students.id');
            $insights = AiInsight::whereIn('student_id', $studentIds)
                ->with(['student.user'])
                ->recent(10)
                ->get();

            $students = $user->parent->students;
        }

        // Calculate summary statistics
        $summary = [
            'total' => $insights->count(),
            'unread' => $insights->where('is_read', false)->count(),
            'high_priority' => $insights->whereIn('severity', ['high', 'critical'])->count(),
            'actioned' => $insights->where('is_actioned', true)->count(),
        ];

        $categoryDistribution = $insights->groupBy('category')
            ->map(fn($group) => $group->count())
            ->toArray();

        $severityDistribution = $insights->groupBy('severity')
            ->map(fn($group) => $group->count())
            ->toArray();

        return view('ai-insights.dashboard', compact(
            'insights',
            'students',
            'summary',
            'categoryDistribution',
            'severityDistribution'
        ));
    }

    public function generateInsights(Request $request)
    {
        $this->authorizeModuleAccess();
        if (!$request->user()->isSuperAdmin() && !$request->user()->isUniversityAdmin()) {
            abort(403);
        }

        $count = AiInsight::batchGenerateForStudents($request->user()->isUniversityAdmin() ? $request->user()->university_id : null);

        $this->logActivity('generated', "Generated {$count} AI insights");

        return $this->success("Successfully generated {$count} AI insights.");
    }

    public function studentInsights(Student $student)
    {
        $this->authorizeModuleAccess();
        $this->authorizeStudent($student);

        $insights = AiInsight::where('student_id', $student->id)
            ->with('user')
            ->latest()
            ->paginate(20);

        return view('ai-insights.student', compact('student', 'insights'));
    }

    public function predictions(Request $request)
    {
        $this->authorizeModuleAccess();
        $user = auth()->user();
        $predictions = collect();

        if ($user->isSuperAdmin() || $user->isUniversityAdmin()) {
            $studentsQuery = Student::query();
            if ($user->isUniversityAdmin()) {
                $studentsQuery->where('university_id', $user->university_id);
            }
            $students = $studentsQuery
                ->active()
                ->with('user')
                ->get();

            foreach ($students as $student) {
                $gpa = $student->cgpa ?? 0;
                $attendanceRate = $student->getAttendanceRate();

                $riskLevel = 'low';
                $riskFactors = [];

                if ($gpa < 2.0) {
                    $riskLevel = 'high';
                    $riskFactors[] = 'Low GPA (' . $gpa . ')';
                } elseif ($gpa < 2.5) {
                    $riskLevel = 'medium';
                    $riskFactors[] = 'Below average GPA';
                }

                if ($attendanceRate < 60) {
                    $riskLevel = 'high';
                    $riskFactors[] = 'Poor attendance (' . $attendanceRate . '%)';
                } elseif ($attendanceRate < 75 && $riskLevel === 'low') {
                    $riskLevel = 'medium';
                    $riskFactors[] = 'Low attendance';
                }

                $predictions->push([
                    'student' => $student,
                    'risk_level' => $riskLevel,
                    'risk_factors' => $riskFactors,
                    'predicted_gpa' => $this->predictGPA($student),
                    'recommendations' => $this->generateRecommendations($student, $riskLevel),
                ]);
            }
        }

        $predictions = $predictions->sortByDesc(fn($p) => match($p['risk_level']) {
            'high' => 3,
            'medium' => 2,
            default => 1,
        });

        return view('ai-insights.predictions', compact('predictions'));
    }

    private function predictGPA(Student $student): float
    {
        $currentGPA = $student->cgpa ?? 0;
        $attendanceRate = $student->getAttendanceRate();
        $recentResults = $student->getRecentResults(3);
        $avgRecentScore = $recentResults->avg('total_score') ?? 0;

        // Simple prediction model
        $attendanceFactor = min(1, $attendanceRate / 100);
        $recentPerformanceFactor = $avgRecentScore > 0 ? ($avgRecentScore / 100) * 4 : $currentGPA;

        $predictedGPA = ($currentGPA * 0.4) + ($recentPerformanceFactor * 0.4) + ($currentGPA * $attendanceFactor * 0.2);

        return round(max(0, min(4, $predictedGPA)), 2);
    }

    private function generateRecommendations(Student $student, string $riskLevel): array
    {
        $recommendations = [];

        if ($riskLevel === 'high') {
            $recommendations[] = 'Immediate academic counseling recommended';
            $recommendations[] = 'Schedule meeting with academic advisor';
            $recommendations[] = 'Consider reducing course load';
        } elseif ($riskLevel === 'medium') {
            $recommendations[] = 'Schedule check-in with advisor';
            $recommendations[] = 'Focus on improving study habits';
        } else {
            $recommendations[] = 'Continue current performance';
            $recommendations[] = 'Consider advanced courses or honors programs';
        }

        $gpa = $student->cgpa ?? 0;
        if ($gpa > 0 && $gpa < 2.5) {
            $recommendations[] = 'Attend tutoring sessions for weak subjects';
        }

        $attendanceRate = $student->getAttendanceRate();
        if ($attendanceRate < 75) {
            $recommendations[] = 'Improve class attendance';
            $recommendations[] = 'Set up attendance reminders';
        }

        return array_unique($recommendations);
    }

    private function authorizeInsight(AiInsight $insight): void
    {
        $user = auth()->user();

        if ($user->isSuperAdmin()) return;
        if ($user->isUniversityAdmin() && $insight->student?->university_id === $user->university_id) return;
        if ($user->isStudent() && $insight->student_id === $user->student?->id) return;
        if ($user->isParent() && $insight->student?->university_id === $user->university_id && $user->parent?->students->contains($insight->student_id)) return;

        abort(403);
    }

    private function authorizeStudent(Student $student): void
    {
        $user = auth()->user();

        if ($user->isSuperAdmin()) return;
        if ($user->isUniversityAdmin() && $student->university_id === $user->university_id) return;
        if ($user->isStudent() && $student->id === $user->student?->id) return;
        if ($user->isParent() && $student->university_id === $user->university_id && $user->parent?->students->contains($student->id)) return;

        abort(403);
    }

    private function authorizeModuleAccess(): void
    {
        $user = auth()->user();

        if (!$user->isSuperAdmin() && !$user->isUniversityAdmin() && !$user->isStudent() && !$user->isParent()) {
            abort(403);
        }
    }
}
