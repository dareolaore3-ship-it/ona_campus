<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiInsight extends Model
{
    use HasFactory;

    protected $table = 'ai_insights';

    protected $fillable = [
        'user_id',
        'student_id',
        'type',
        'title',
        'content',
        'category',
        'severity',
        'metrics',
        'recommendations',
        'is_read',
        'is_actioned',
        'generated_at',
    ];

    protected $casts = [
        'metrics' => 'json',
        'recommendations' => 'json',
        'is_read' => 'boolean',
        'is_actioned' => 'boolean',
        'generated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeBySeverity($query, string $severity)
    {
        return $query->where('severity', $severity);
    }

    public function scopeRecent($query, int $limit = 20)
    {
        return $query->latest('generated_at')->limit($limit);
    }

    public function scopeHighPriority($query)
    {
        return $query->whereIn('severity', ['high', 'critical']);
    }

    public function markAsRead(): void
    {
        if (!$this->is_read) {
            $this->update(['is_read' => true]);
        }
    }

    public function markAsActioned(): void
    {
        $this->update(['is_actioned' => true]);
    }

    public function getSeverityColor(): string
    {
        return match($this->severity) {
            'critical' => 'danger',
            'high' => 'warning',
            'medium' => 'info',
            'low' => 'success',
            default => 'secondary',
        };
    }

    public function getCategoryIcon(): string
    {
        return match($this->category) {
            'performance' => 'chart-bar',
            'attendance' => 'clipboard-check',
            'engagement' => 'users',
            'risk' => 'exclamation-triangle',
            'recommendation' => 'light-bulb',
            'prediction' => 'crystal-ball',
            default => 'sparkles',
        };
    }

    public function getCategoryLabel(): string
    {
        return ucfirst($this->category);
    }

    public function getTimeAgo(): string
    {
        return $this->generated_at->diffForHumans();
    }

    public static function generateInsight(int $studentId, string $category, array $data = []): self
    {
        $student = Student::findOrFail($studentId);

        $insightData = match($category) {
            'performance' => self::analyzePerformance($student),
            'attendance' => self::analyzeAttendance($student),
            'engagement' => self::analyzeEngagement($student),
            'risk' => self::analyzeRisk($student),
            default => self::generateGeneralInsight($student),
        };

        return self::create(array_merge([
            'user_id' => $student->user_id,
            'student_id' => $studentId,
            'category' => $category,
            'generated_at' => now(),
        ], $insightData, $data));
    }

    private static function analyzePerformance(Student $student): array
    {
        $gpa = $student->cgpa ?? 0;
        $recentResults = $student->getRecentResults(3);
        $avgScore = $recentResults->avg('total_score') ?? 0;

        $trend = 'stable';
        if ($recentResults->count() >= 2) {
            $first = $recentResults->first()->total_score ?? 0;
            $last = $recentResults->last()->total_score ?? 0;
            $trend = $last > $first ? 'improving' : ($last < $first ? 'declining' : 'stable');
        }

        $severity = $gpa >= 3.5 ? 'low' : ($gpa >= 2.5 ? 'medium' : ($gpa >= 2.0 ? 'high' : 'critical'));

        return [
            'type' => 'performance_analysis',
            'title' => "Performance Analysis for {$student->user->name}",
            'content' => "Current GPA: {$gpa}. Recent average score: {$avgScore}%. Overall trend: {$trend}.",
            'severity' => $severity,
            'metrics' => [
                'gpa' => $gpa,
                'average_score' => round($avgScore, 1),
                'trend' => $trend,
                'total_courses' => $student->getCurrentEnrollments()->count(),
            ],
            'recommendations' => match(true) {
                $gpa < 2.0 => ['Schedule academic counseling', 'Consider reducing course load', 'Attend tutoring sessions'],
                $gpa < 2.5 => ['Focus on weak subjects', 'Meet with academic advisor', 'Improve study habits'],
                $gpa < 3.5 => ['Maintain current performance', 'Target higher grades in electives'],
                default => ['Excellent performance! Consider honors programs', 'Mentor other students'],
            },
        ];
    }

    private static function analyzeAttendance(Student $student): array
    {
        $stats = $student->getAttendanceStats();
        $rate = $stats['rate'] ?? 0;

        $severity = $rate >= 90 ? 'low' : ($rate >= 75 ? 'medium' : ($rate >= 60 ? 'high' : 'critical'));

        return [
            'type' => 'attendance_analysis',
            'title' => "Attendance Alert: {$student->user->name}",
            'content' => "Attendance rate is {$rate}%. Total classes: {$stats['total']}, Present: {$stats['present']}, Absent: {$stats['absent']}, Late: {$stats['late']}.",
            'severity' => $severity,
            'metrics' => $stats,
            'recommendations' => match(true) {
                $rate < 60 => ['Immediate intervention required', 'Contact parents/guardians', 'Review attendance policy'],
                $rate < 75 => ['Monitor attendance closely', 'Set up attendance reminders', 'Address underlying issues'],
                $rate < 90 => ['Minor improvements needed', 'Set personal attendance goals'],
                default => ['Excellent attendance! Keep it up'],
            },
        ];
    }

    private static function analyzeEngagement(Student $student): array
    {
        $discussions = $student->user->discussions()->count();
        $comments = $student->user->comments()->count();
        $messages = $student->user->sentMessages()->count();

        $engagementScore = min(100, ($discussions * 10) + ($comments * 5) + ($messages * 2));

        return [
            'type' => 'engagement_analysis',
            'title' => "Engagement Report: {$student->user->name}",
            'content' => "Engagement score: {$engagementScore}/100. Discussions: {$discussions}, Comments: {$comments}, Messages: {$messages}.",
            'severity' => $engagementScore > 70 ? 'low' : ($engagementScore > 40 ? 'medium' : 'high'),
            'metrics' => [
                'engagement_score' => $engagementScore,
                'discussions' => $discussions,
                'comments' => $comments,
                'messages' => $messages,
            ],
            'recommendations' => $engagementScore < 40
                ? ['Encourage community participation', 'Join study groups', 'Participate in discussions']
                : ['Continue active participation', 'Consider becoming a community leader'],
        ];
    }

    private static function analyzeRisk(Student $student): array
    {
        $gpa = $student->cgpa ?? 0;
        $attendanceRate = $student->getAttendanceRate();
        $paymentSummary = $student->getPaymentSummary();
        $overduePayments = $paymentSummary['overdue_count'] ?? 0;

        $riskFactors = [];
        $riskScore = 0;

        if ($gpa < 2.0) { $riskFactors[] = 'Low GPA'; $riskScore += 40; }
        elseif ($gpa < 2.5) { $riskFactors[] = 'Below average GPA'; $riskScore += 25; }

        if ($attendanceRate < 60) { $riskFactors[] = 'Poor attendance'; $riskScore += 30; }
        elseif ($attendanceRate < 75) { $riskFactors[] = 'Low attendance'; $riskScore += 15; }

        if ($overduePayments > 2) { $riskFactors[] = 'Payment issues'; $riskScore += 20; }
        elseif ($overduePayments > 0) { $riskFactors[] = 'Pending payments'; $riskScore += 10; }

        $severity = $riskScore >= 70 ? 'critical' : ($riskScore >= 50 ? 'high' : ($riskScore >= 30 ? 'medium' : 'low'));

        return [
            'type' => 'risk_assessment',
            'title' => "Risk Assessment: {$student->user->name}",
            'content' => "Risk score: {$riskScore}/100. " . (empty($riskFactors) ? 'No significant risk factors identified.' : 'Risk factors: ' . implode(', ', $riskFactors)),
            'severity' => $severity,
            'metrics' => [
                'risk_score' => $riskScore,
                'gpa' => $gpa,
                'attendance_rate' => $attendanceRate,
                'overdue_payments' => $overduePayments,
                'risk_factors' => $riskFactors,
            ],
            'recommendations' => match(true) {
                $riskScore >= 70 => ['Immediate academic intervention', 'Schedule counseling session', 'Contact parents', 'Review academic standing'],
                $riskScore >= 50 => ['Schedule advisor meeting', 'Set improvement goals', 'Monitor progress weekly'],
                $riskScore >= 30 => ['Provide support resources', 'Regular check-ins'],
                default => ['Continue monitoring', 'Maintain current trajectory'],
            },
        ];
    }

    private static function generateGeneralInsight(Student $student): array
    {
        return [
            'type' => 'general_insight',
            'title' => "Student Overview: {$student->user->name}",
            'content' => "General wellness check for {$student->user->name}. Status: {$student->enrollment_status}, Year: {$student->year}, Semester: {$student->semester}.",
            'severity' => 'info',
            'metrics' => [
                'enrollment_status' => $student->enrollment_status,
                'year' => $student->year,
                'semester' => $student->semester,
                'cgpa' => $student->cgpa,
            ],
            'recommendations' => ['Regular review recommended'],
        ];
    }

    public static function batchGenerateForStudents(?int $universityId = null): int
    {
        $count = 0;
        $students = Student::active()
            ->when($universityId, fn ($query) => $query->where('university_id', $universityId))
            ->get();

        foreach ($students as $student) {
            // Performance insight
            self::generateInsight($student->id, 'performance');
            $count++;

            // Attendance insight
            if ($student->attendances()->count() > 0) {
                self::generateInsight($student->id, 'attendance');
                $count++;
            }

            // Risk assessment
            self::generateInsight($student->id, 'risk');
            $count++;
        }

        return $count;
    }
}
