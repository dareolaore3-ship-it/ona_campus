@extends('layouts.app')
@section('title', 'Payments · ' . institution_name())
@php $filtered = collect(request()->only(['student_id', 'academic_year', 'status', 'type']))->filter()->isNotEmpty(); @endphp
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Finance" title="Recorded payments" subtitle="Every fee on the invoice ledger, including payments taken through bank transfer, POS or teller. Totals match the finance overview.">
        <a href="{{ route('universityadmin.payments.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Record a payment</a>
        <a href="{{ route('finance.index') }}" class="btn-secondary">Invoices &amp; verification</a>
    </x-page-header>

    <section aria-label="Totals{{ $filtered ? ' for this filter' : '' }}" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-stat label="Billed" :value="money($summary['total_due'])" icon="receipt" />
        <x-stat label="Collected" :value="money($summary['total_paid'])" icon="wallet" />
        <x-stat label="Outstanding" :value="money($summary['total_pending'])" icon="hourglass" />
        <x-stat label="Overdue" :value="money($summary['total_overdue'])" icon="triangle-alert" tone="accent" />
    </section>

    <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_.9fr_.9fr_auto] lg:items-end" role="search" aria-label="Filter payments">
        <div><label for="f-student" class="form-label">Student</label><select id="f-student" name="student_id" class="form-input"><option value="">All students</option>@foreach($students as $student)<option value="{{ $student->id }}" @selected(request('student_id') == $student->id)>{{ $student->student_id }} · {{ $student->user->name }}</option>@endforeach</select></div>
        <div><label for="f-year" class="form-label">Session</label><input id="f-year" name="academic_year" value="{{ request('academic_year') }}" class="form-input" placeholder="2026-2027" pattern="\d{4}-\d{4}"></div>
        <div><label for="f-status" class="form-label">Status</label><select id="f-status" name="status" class="form-input"><option value="">Any</option>@foreach(['paid', 'partial', 'pending', 'overdue'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
        <div><label for="f-type" class="form-label">Fee type</label><select id="f-type" name="type" class="form-input"><option value="">Any</option>@foreach(['tuition', 'hostel', 'library', 'exam', 'miscellaneous', 'scholarship', 'refund'] as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ ucfirst($t) }}</option>@endforeach</select></div>
        <div class="flex gap-2"><button class="btn-secondary" type="submit"><x-icon name="filter" class="h-4 w-4" /> Filter</button>@if($filtered)<a href="{{ route('universityadmin.payments') }}" class="btn-ghost">Clear</a>@endif</div>
    </form>

    @if($payments->isEmpty())
        <x-empty :title="$filtered ? 'No payments match these filters' : 'No payments recorded yet'" icon="receipt">@if($filtered)Try another student or session.@else Record a payment taken offline, or let students pay against their invoices from the fees portal.@endif</x-empty>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Recorded payments</caption>
                <thead><tr><th scope="col">Student</th><th scope="col">Fee</th><th scope="col" class="num">Amount</th><th scope="col" class="num">Paid</th><th scope="col" class="num">Balance</th><th scope="col">Status</th><th scope="col">Reference</th><th scope="col">Date</th></tr></thead>
                <tbody>
                    @foreach($payments as $invoice)
                        <tr>
                            <td><span class="font-medium text-ink">{{ $invoice->student?->user?->name }}</span><span class="block font-mono text-xs text-ink-muted">{{ $invoice->student?->student_id }}</span></td>
                            <td><span>{{ $invoice->label() }}</span><span class="block whitespace-nowrap text-xs text-ink-muted">{{ $invoice->academic_year ?? 'No session' }}</span></td>
                            <td class="num">{{ money($invoice->total) }}</td>
                            <td class="num">{{ money($invoice->amount_paid) }}</td>
                            <td class="num font-medium text-ink">{{ money($invoice->balance()) }}</td>
                            <td><span class="badge-{{ $invoice->statusTone() }}">{{ $invoice->statusLabel() }}</span></td>
                            <td class="whitespace-nowrap font-mono text-xs"><a href="{{ route('finance.invoices.show', $invoice) }}" class="link">{{ $invoice->referenceLabel() }}</a></td>
                            <td class="whitespace-nowrap">{{ ($invoice->lastPaidOn() ?? $invoice->created_at)?->format('j M Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $payments->links() }}
    @endif
</div>
@endsection
