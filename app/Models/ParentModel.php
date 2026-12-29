<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParentModel extends Model
{
    use HasFactory;

    protected $table = 'parents';

    protected $fillable = [
        'user_id',
        'parent_id',
        'occupation',
        'relationship',
        'emergency_contact',
        'emergency_contact_name',
        'notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function students(): BelongsToMany
    {
        $universityId = $this->user?->university_id;
        // Access requires an institution, an institution policy that allows parent
        // access, and a link the student approved and has not withdrawn.
        $policyAllows = (bool) $this->user?->university?->allowsParentAccess();

        return $this->belongsToMany(Student::class, 'parent_child_links', 'parent_id', 'student_id')
            ->when(
                $universityId !== null && $policyAllows,
                fn ($query) => $query->where('students.university_id', $universityId),
                fn ($query) => $query->whereRaw('1 = 0')
            )
            ->wherePivot('status', 'approved')
            ->wherePivotNotNull('verified_at')
            ->wherePivotNull('revoked_at')
            ->withPivot('status', 'relationship', 'requested_at', 'approved_at', 'verified_at')
            ->withTimestamps();
    }

    public function childLinks(): HasMany { return $this->hasMany(ParentChildLink::class, 'parent_id'); }

    /** Archived rows of the old recorded-payments ledger that named this parent (read-only). */
    public function legacyPayments(): HasMany
    {
        return $this->hasMany(LegacyPayment::class, 'parent_id');
    }

    public function getChildrenCount(): int
    {
        return $this->students()->count();
    }

    public function getChildrenPerformance(): array
    {
        $performance = [];

        foreach ($this->students as $student) {
            $performance[] = [
                'student' => $student,
                'gpa' => $student->cgpa,
                'attendance_rate' => $student->getAttendanceRate(),
                'current_enrollments' => $student->getCurrentEnrollments()->count(),
                'latest_results' => $student->getRecentResults(3),
            ];
        }

        return $performance;
    }

    public function getTotalPaymentsDue(): float
    {
        $ledger = app(\App\Services\Finance\FeeLedger::class);

        return $ledger->summarize($ledger->invoicesFor($this->students->pluck('id'))->withoutGlobalScope('institution')->get())['total_balance'];
    }

    public function getUnreadNotifications(): int
    {
        return $this->user->notifications()->where('is_read', false)->count();
    }

    public function getUpcomingEvents(): array
    {
        return Announcement::whereIn('target_audience', ['parents', 'all'])
            ->whereHas('user', fn ($query) => $query->where('university_id', $this->user->university_id))
            ->where('status', 'published')
            ->where(function ($query) {
                $query->whereNull('publish_at')->orWhere('publish_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->latest()
            ->limit(5)
            ->get()
            ->toArray();
    }
}
