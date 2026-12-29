@extends('layouts.app')
@section('title', 'Record a payment · ' . institution_name())
@php $currency = strtoupper(current_institution()?->setting('currency') ?? 'NGN'); @endphp
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <x-page-header eyebrow="Finance" title="Record a payment" subtitle="For money already received through an approved channel such as bank transfer, POS or teller. Nothing is charged here.">
        <a href="{{ route('universityadmin.payments') }}" class="btn-ghost"><x-icon name="arrow-left" class="h-4 w-4" /> All payments</a>
    </x-page-header>

    <form method="POST" action="{{ route('universityadmin.payments.store') }}" class="space-y-5">
        @csrf
        @if($errors->any())<div class="alert-danger" role="alert"><x-icon name="circle-alert" class="h-5 w-5 shrink-0" /><span>The payment was not saved. Check the fields below.</span></div>@endif

        <fieldset class="fieldset">
            <legend class="fieldset-legend">Who and what for</legend>
            <div class="space-y-4">
                <div><label class="form-label" for="student_id">Student</label><select id="student_id" name="student_id" class="form-input" required><option value="">Choose a student…</option>@foreach($students as $student)<option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->student_id }} · {{ $student->user->name }}</option>@endforeach</select>@error('student_id')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div class="field-grid lg:grid-cols-3">
                    <div><label class="form-label" for="academic_year">Academic session</label><input id="academic_year" name="academic_year" value="{{ old('academic_year', now()->year . '-' . (now()->year + 1)) }}" class="form-input" placeholder="2026-2027" pattern="\d{4}-\d{4}" required>@error('academic_year')<p class="form-error">{{ $message }}</p>@enderror</div>
                    <div><label class="form-label" for="semester">Semester</label><select id="semester" name="semester" class="form-input" required>@foreach(['1' => 'First', '2' => 'Second', '3' => 'Third'] as $v => $l)<option value="{{ $v }}" @selected(old('semester', '1') == $v)>{{ $l }}</option>@endforeach</select>@error('semester')<p class="form-error">{{ $message }}</p>@enderror</div>
                    <div><label class="form-label" for="type">Fee type</label><select id="type" name="type" class="form-input" required>@foreach(['tuition','hostel','library','exam','miscellaneous','scholarship','refund'] as $type)<option value="{{ $type }}" @selected(old('type') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></div>
                </div>
                <p class="form-help">The student must be enrolled for the session and semester you choose.</p>
            </div>
        </fieldset>

        <fieldset class="fieldset">
            <legend class="fieldset-legend">Amounts <span class="font-sans text-xs font-normal text-ink-muted">in {{ $currency }}</span></legend>
            <div class="field-grid lg:grid-cols-3">
                <div><label class="form-label" for="amount">Fee amount</label><input id="amount" name="amount" type="number" step="0.01" min="0.01" inputmode="decimal" value="{{ old('amount') }}" class="form-input" required>@error('amount')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="paid_amount">Amount received</label><input id="paid_amount" name="paid_amount" type="number" step="0.01" min="0" inputmode="decimal" value="{{ old('paid_amount', 0) }}" class="form-input" required>@error('paid_amount')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="due_date">Due date <span class="font-normal text-ink-muted">(optional)</span></label><input id="due_date" name="due_date" type="date" value="{{ old('due_date') }}" class="form-input"></div>
            </div>
        </fieldset>

        <fieldset class="fieldset">
            <legend class="fieldset-legend">Receipt details</legend>
            <div class="field-grid lg:grid-cols-3">
                <div><label class="form-label" for="paid_date">Date received</label><input id="paid_date" name="paid_date" type="date" value="{{ old('paid_date', now()->toDateString()) }}" class="form-input"></div>
                <div><label class="form-label" for="payment_method">Method</label><input id="payment_method" name="payment_method" value="{{ old('payment_method') }}" class="form-input" list="pay-methods" placeholder="Bank transfer"><datalist id="pay-methods"><option value="Bank transfer"><option value="POS"><option value="Bank teller"><option value="Cash office"></datalist></div>
                <div><label class="form-label" for="reference_number">Reference <span class="font-normal text-ink-muted">(optional)</span></label><input id="reference_number" name="reference_number" value="{{ old('reference_number') }}" maxlength="40" class="form-input font-mono">@error('reference_number')<p class="form-error">{{ $message }}</p>@enderror</div>
            </div>
            <p class="form-help mt-3">Leave the reference blank and one is generated, for example PAY-{{ now()->year }}-000123.</p>
        </fieldset>

        <div class="flex flex-wrap gap-2"><button class="btn-primary" type="submit">Save payment</button><a href="{{ route('universityadmin.payments') }}" class="btn-ghost">Cancel</a></div>
    </form>
</div>
@endsection
