{{-- Institution rules form fields; expects \$institution. Shared by the institution admin and super admin. --}}
    <fieldset class="fieldset">
        <legend class="fieldset-legend">Results</legend>
        <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="results_require_approval" value="1" class="form-check mt-0.5" @checked($institution->setting('results_require_approval'))>
            <span><span class="font-medium">Results need approval before publication</span><span class="block text-ink-muted">Lecturers submit; an administrator approves and publishes. Recommended.</span></span></label>
        <label class="mt-3 flex items-start gap-3 text-sm"><input type="checkbox" name="results_require_hod_review" value="1" class="form-check mt-0.5" @checked($institution->setting('results_require_hod_review'))>
            <span><span class="font-medium">Head of department reviews first</span><span class="block text-ink-muted">Submitted results go to the course's HOD before the institution can approve them.</span></span></label>
        <label class="mt-3 flex items-start gap-3 text-sm"><input type="checkbox" name="results_require_faculty_review" value="1" class="form-check mt-0.5" @checked($institution->setting('results_require_faculty_review'))>
            <span><span class="font-medium">Faculty officer reviews next</span><span class="block text-ink-muted">After any HOD review, the faculty officer signs off before institution approval.</span></span></label>
    </fieldset>
    <fieldset class="fieldset">
        <legend class="fieldset-legend">Course registration</legend>
        <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="registration_requires_approval" value="1" class="form-check mt-0.5" @checked($institution->setting('registration_requires_approval'))>
            <span><span class="font-medium">Registrations need approval</span><span class="block text-ink-muted">Each registration waits for the registry or an administrator.</span></span></label>
        <label class="mt-3 flex items-start gap-3 text-sm"><input type="checkbox" name="registration_requires_hod_approval" value="1" class="form-check mt-0.5" @checked($institution->setting('registration_requires_hod_approval'))>
            <span><span class="font-medium">Head of department approves first</span><span class="block text-ink-muted">The course's HOD signs off before the registry gives the final approval.</span></span></label>
        <div class="field-grid mt-4">
            <div><label class="form-label" for="min">Minimum units per term</label><input id="min" type="number" name="min_credits_per_term" min="0" max="60" class="form-input" value="{{ old('min_credits_per_term', $institution->setting('min_credits_per_term')) }}"></div>
            <div><label class="form-label" for="max">Maximum units per term</label><input id="max" type="number" name="max_credits_per_term" min="1" max="60" class="form-input" value="{{ old('max_credits_per_term', $institution->setting('max_credits_per_term')) }}"></div>
        </div>
        <p class="form-help">The maximum is enforced when students register. The minimum is shown to students as guidance.</p>
    </fieldset>
    <fieldset class="fieldset">
        <legend class="fieldset-legend">Attendance</legend>
        <div><label class="form-label" for="thr">Minimum attendance (%)</label><input id="thr" type="number" name="attendance_threshold" min="0" max="100" class="form-input max-w-[10rem]" value="{{ old('attendance_threshold', $institution->setting('attendance_threshold')) }}"></div>
        <p class="form-help">Students below this level (after at least three registers) get one alert per course and term; consenting guardians are told too.</p>
        <label class="mt-4 flex items-center gap-3 text-sm"><input type="checkbox" name="late_counts_as_present" value="1" class="form-check" @checked($institution->setting('late_counts_as_present'))> Late arrivals count as attended</label>
        <input type="hidden" name="notify_parents_attendance" value="0">
        <label class="mt-3 flex items-center gap-3 text-sm"><input type="checkbox" name="notify_parents_attendance" value="1" class="form-check" @checked($institution->setting('notify_parents_attendance'))> Alert verified parents when a child falls below the threshold</label>
    </fieldset>
    <fieldset class="fieldset">
        <legend class="fieldset-legend">Admissions & records</legend>
        <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="admissions_open" value="1" class="form-check mt-0.5" @checked($institution->setting('admissions_open'))>
            <span><span class="font-medium">Accept online applications</span><span class="block text-ink-muted">Applicants can apply to programmes marked “accepting applications” from your public page.</span></span></label>
        <div class="mt-4"><label class="form-label" for="prefix">Student number prefix</label><input id="prefix" name="student_id_prefix" class="form-input max-w-[12rem]" value="{{ old('student_id_prefix', $institution->setting('student_id_prefix')) }}" placeholder="{{ $institution->code ?: 'STU' }}"><p class="form-help">New students get numbers like {{ strtoupper($institution->setting('student_id_prefix') ?: ($institution->code ?: 'STU')) }}/{{ now()->year }}/0001.</p></div>
    </fieldset>
    <fieldset class="fieldset">
        <legend class="fieldset-legend">Library</legend>
        <div class="grid gap-4 sm:grid-cols-3">
            <div><label class="form-label" for="loan_days">Loan period (days)</label><input id="loan_days" type="number" name="library_loan_days" min="1" max="120" class="form-input" value="{{ old('library_loan_days', $institution->setting('library_loan_days')) }}"></div>
            <div><label class="form-label" for="fine">Fine per overdue day</label><input id="fine" type="number" step="0.01" name="library_fine_per_day" min="0" class="form-input" value="{{ old('library_fine_per_day', $institution->setting('library_fine_per_day')) }}"></div>
            <div><label class="form-label" for="max_loans">Books per borrower</label><input id="max_loans" type="number" name="library_max_loans" min="1" max="50" class="form-input" value="{{ old('library_max_loans', $institution->setting('library_max_loans')) }}"></div>
        </div>
    </fieldset>
    <fieldset class="fieldset lg:col-span-2">
        <legend class="fieldset-legend">Fees</legend>
        <div class="grid gap-4 sm:grid-cols-[10rem_1fr]">
            <div><label class="form-label" for="cur">Currency</label><input id="cur" name="currency" maxlength="3" class="form-input uppercase" value="{{ old('currency', $institution->setting('currency')) }}"></div>
            <div><label class="form-label" for="bank">Payment instructions shown to students and parents</label><textarea id="bank" name="bank_payment_instructions" rows="3" class="form-input" placeholder="Account name, bank and account number for school fees. Do not put passwords or PINs here.">{{ old('bank_payment_instructions', $institution->setting('bank_payment_instructions')) }}</textarea></div>
        </div>
        <p class="form-help">No online payment gateway is connected. Payers submit their bank reference and the bursary verifies it before the balance changes.</p>
    </fieldset>
