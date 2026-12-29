@props(['status'])
@php
    $map = [
        'published' => 'success', 'approved' => 'success', 'verified' => 'success', 'paid' => 'success', 'enrolled' => 'success', 'admitted' => 'success', 'active' => 'success', 'present' => 'success', 'answered' => 'success', 'returned' => 'success',
        'submitted' => 'info', 'hod_approved' => 'info', 'faculty_approved' => 'info', 'under_review' => 'info', 'partial' => 'info', 'late' => 'info', 'open' => 'warning',
        'pending' => 'warning', 'unpaid' => 'warning', 'draft' => 'secondary', 'excused' => 'secondary', 'withdrawn' => 'secondary', 'cancelled' => 'secondary', 'dropped' => 'secondary', 'closed' => 'secondary',
        'rejected' => 'danger', 'absent' => 'danger', 'overdue' => 'danger', 'suspended' => 'danger',
    ];
    $tone = $map[$status] ?? 'secondary';
@endphp
<span class="badge-{{ $tone }}">{{ \Illuminate\Support\Str::headline(str_replace('_', ' ', (string) $status)) }}</span>
