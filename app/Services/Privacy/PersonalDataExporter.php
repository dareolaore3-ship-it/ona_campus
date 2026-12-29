<?php

namespace App\Services\Privacy;

use App\Models\ActivityLog;
use App\Models\Message;
use App\Models\User;

/**
 * Builds a machine-readable copy of the personal data the platform holds about
 * one user (NDPA 2023 right of access / data portability). Secrets such as the
 * password hash and remember token are never included.
 */
class PersonalDataExporter
{
    public function export(User $user): array
    {
        $user->loadMissing(['role', 'university']);

        $data = [
            'generated_at' => now()->toIso8601String(),
            'product' => brand_name(),
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'gender' => $user->gender,
                'date_of_birth' => $user->date_of_birth?->toDateString(),
                'role' => $user->role?->name,
                'institution' => $user->university?->name,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'privacy_accepted_at' => $user->privacy_accepted_at ? (string) $user->privacy_accepted_at : null,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
        ];

        if ($user->student) {
            $student = $user->student()->with(['department', 'enrollments.course', 'results.course', 'invoices.payments'])->first();
            $data['student_record'] = [
                'student_id' => $student->student_id,
                'department' => $student->department?->name,
                'year' => $student->year,
                'semester' => $student->semester,
                'enrollment_status' => $student->enrollment_status,
                'enrollments' => $student->enrollments->map(fn ($e) => [
                    'course' => $e->course?->code . ' ' . $e->course?->name,
                    'status' => $e->status,
                    'created_at' => $e->created_at?->toIso8601String(),
                ])->values()->all(),
                'published_results' => $student->results->where('status', 'published')->map(fn ($r) => [
                    'course' => $r->course?->code . ' ' . $r->course?->name,
                    'score' => $r->total_score,
                    'grade' => $r->grade,
                    'academic_year' => $r->academic_year,
                    'semester' => $r->semester,
                ])->values()->all(),
                'invoices' => $student->invoices->map(fn ($i) => [
                    'number' => $i->number,
                    'academic_year' => $i->academic_year,
                    'semester' => $i->semester,
                    'total' => $i->total,
                    'amount_paid' => $i->amount_paid,
                    'status' => $i->status,
                    'payments' => $i->payments->map(fn ($p) => [
                        'reference' => $p->reference,
                        'amount' => $p->amount,
                        'paid_on' => $p->paid_on?->toDateString(),
                        'status' => $p->status,
                        'receipt_number' => $p->receipt_number,
                    ])->values()->all(),
                ])->values()->all(),
                'parent_links' => $student->hasMany(\App\Models\ParentChildLink::class)->with('parent.user')->get()->map(fn ($link) => [
                    'parent' => $link->parent?->user?->name,
                    'status' => $link->status,
                    'approved_at' => $link->approved_at?->toIso8601String(),
                    'revoked_at' => $link->revoked_at ? (string) $link->revoked_at : null,
                ])->values()->all(),
            ];
        }

        if ($user->parent) {
            $data['parent_record'] = [
                'parent_id' => $user->parent->parent_id,
                'occupation' => $user->parent->occupation,
                'relationship' => $user->parent->relationship,
                'child_links' => $user->parent->childLinks()->with('student.user')->get()->map(fn ($link) => [
                    'student' => $link->student?->user?->name,
                    'status' => $link->status,
                    'requested_at' => $link->requested_at?->toIso8601String(),
                ])->values()->all(),
            ];
        }

        if ($user->lecturer) {
            $data['staff_record'] = [
                'employee_id' => $user->lecturer->employee_id,
                'department' => $user->lecturer->department?->name,
            ];
        }

        $data['messages'] = Message::where('sender_id', $user->id)->orWhere('receiver_id', $user->id)
            ->with(['sender:id,name', 'receiver:id,name'])->latest()->limit(1000)->get()
            ->map(fn ($m) => [
                'direction' => $m->sender_id === $user->id ? 'sent' : 'received',
                'counterpart' => $m->sender_id === $user->id ? $m->receiver?->name : $m->sender?->name,
                'subject' => $m->subject,
                'content' => $m->content,
                'sent_at' => $m->created_at?->toIso8601String(),
            ])->values()->all();

        $data['discussions'] = $user->discussions()->latest()->limit(1000)->get(['title', 'content', 'created_at'])
            ->map(fn ($d) => ['title' => $d->title, 'content' => $d->content, 'created_at' => $d->created_at?->toIso8601String()])->all();

        $data['activity_log'] = ActivityLog::where('user_id', $user->id)->latest()->limit(500)->get(['action', 'description', 'created_at'])
            ->map(fn ($a) => ['action' => $a->action, 'description' => $a->description, 'at' => $a->created_at?->toIso8601String()])->all();

        return $data;
    }
}
