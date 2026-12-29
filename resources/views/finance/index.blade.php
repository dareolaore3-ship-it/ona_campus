@extends('layouts.app')
@section('title', 'Finance · ' . institution_name())
@php($breadcrumbs = ['Finance' => null])
@section('content')
<x-page-header eyebrow="Bursary" title="Finance overview" :subtitle="'Session ' . $year . '. Balances change only when a payment is verified against your bank records.'">
    <a href="{{ route('finance.setup') }}" class="btn-secondary"><x-icon name="coins" class="h-4 w-4" /> Fee setup & invoicing</a>
    <a href="{{ route('finance.report', ['academic_year' => $year]) }}" class="btn-ghost"><x-icon name="download" class="h-4 w-4" /> Export CSV</a>
</x-page-header>
<div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4 motion-stagger">
    <x-stat label="Billed" :value="$currency . ' ' . number_format($totals['billed'], 2)" icon="file-text" :hint="$totals['invoices'] . ' invoices'" />
    <x-stat label="Collected (verified)" :value="$currency . ' ' . number_format($totals['collected'], 2)" icon="circle-check" />
    <x-stat label="Outstanding" :value="$currency . ' ' . number_format($totals['outstanding'], 2)" icon="wallet" tone="accent" :hint="$totals['overdue'] . ' overdue'" />
    <x-stat label="Awaiting verification" :value="$currency . ' ' . number_format($totals['pending_verification'], 2)" icon="timer" :hint="$pending->count() . ' payment(s)'" />
</div>
<section class="card mb-8" aria-labelledby="pv-h">
    <div class="card-header"><h2 id="pv-h" class="card-title">Payments to verify</h2></div>
    @forelse($pending as $p)
        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 last:border-0 xl:flex-row xl:items-center xl:justify-between" x-data="{ reject: false }">
            <div class="text-sm"><p class="font-medium text-ink">{{ $currency }} {{ number_format((float) $p->amount, 2) }} · {{ $p->invoice->student->user->name }} ({{ $p->invoice->student->student_id }})</p>
                <p class="text-ink-muted">{{ \App\Models\FeePayment::METHODS[$p->method] ?? $p->method }} · ref <b>{{ $p->reference }}</b> · paid {{ $p->paid_on->format('j M Y') }} · <a class="link" href="{{ route('finance.invoices.show', $p->invoice) }}">{{ $p->invoice->number }}</a> · submitted by {{ $p->submitter?->name ?? '—' }}</p>
                @if($p->evidence_path)<a class="link text-xs" href="{{ route('finance.payments.evidence', $p) }}">View proof of payment</a>@endif</div>
            <form method="POST" action="{{ route('finance.payments.verify', $p) }}" class="flex flex-wrap items-center gap-2">@csrf
                <input x-show="reject" x-cloak name="note" class="form-input !min-h-8 w-56" placeholder="Why it could not be verified" :required="reject" aria-label="Reason">
                <button name="decision" value="verify" class="btn-primary btn-sm" x-show="!reject" onclick="return confirm('Confirm this amount and reference appear on the bank statement?')">Verify</button>
                <button type="button" class="btn-ghost btn-sm" x-show="!reject" @click="reject = true">Reject</button>
                <button name="decision" value="reject" class="btn-danger btn-sm" x-show="reject" x-cloak>Send rejection</button>
            </form>
        </div>
    @empty
        <div class="card-body"><x-empty title="No payments waiting" icon="circle-check" class="border-0" /></div>
    @endforelse
</section>
<section class="card" aria-labelledby="ri-h">
    <div class="card-header"><h2 id="ri-h" class="card-title">Recent invoices</h2></div>
    <div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Invoice</th><th>Student</th><th>Session</th><th class="num">Total</th><th class="num">Balance</th><th>Status</th></tr></thead><tbody>
        @forelse($recentInvoices as $i)
            <tr><td><a class="font-medium text-ink hover:underline" href="{{ route('finance.invoices.show', $i) }}">{{ $i->number }}</a></td><td>{{ $i->student->user->name }}</td><td>{{ $i->academic_year }}</td><td class="num">{{ number_format((float) $i->total, 2) }}</td><td class="num">{{ number_format($i->balance(), 2) }}</td><td><x-status-badge :status="$i->status" /></td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-ink-muted">No invoices yet. Set up fees and issue invoices from <a class="link" href="{{ route('finance.setup') }}">Fee setup</a>.</td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endsection
