<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Academic and operational settings of one institution. Shared by the
 * institution administrator's settings page and the super administrator's
 * institution setup so both validate and store the same keys.
 */
class InstitutionSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Route middleware decides who may reach either form.
    }

    public function rules(): array
    {
        return [
            'min_credits_per_term' => 'required|integer|min:0|max:60',
            'max_credits_per_term' => 'required|integer|min:1|max:60|gte:min_credits_per_term',
            'attendance_threshold' => 'required|integer|min:0|max:100',
            'student_id_prefix' => 'nullable|string|max:12|regex:/^[A-Za-z0-9-]+$/',
            'currency' => 'required|string|size:3',
            'bank_payment_instructions' => 'nullable|string|max:2000',
            'library_loan_days' => 'sometimes|integer|min:1|max:120',
            'library_fine_per_day' => 'sometimes|numeric|min:0|max:100000',
            'library_max_loans' => 'sometimes|integer|min:1|max:50',
        ];
    }

    /** Validated values plus the on/off switches (an unticked box is "off"). */
    public function settings(): array
    {
        $switches = $this->has('notify_parents_attendance') ? ['notify_parents_attendance' => $this->boolean('notify_parents_attendance')] : [];

        return $this->validated() + $switches + [
            'results_require_approval' => $this->boolean('results_require_approval'),
            'registration_requires_approval' => $this->boolean('registration_requires_approval'),
            'registration_requires_hod_approval' => $this->boolean('registration_requires_hod_approval'),
            'results_require_hod_review' => $this->boolean('results_require_hod_review'),
            'results_require_faculty_review' => $this->boolean('results_require_faculty_review'),
            'late_counts_as_present' => $this->boolean('late_counts_as_present'),
            'admissions_open' => $this->boolean('admissions_open'),
        ];
    }
}
