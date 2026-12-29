@extends('layouts.app')
@section('title', 'Invoice ' . $invoice->number)
@php($breadcrumbs = ['Finance' => route('finance.index'), $invoice->number => null])
@section('content')
<x-page-header :eyebrow="$invoice->academic_year . ($invoice->semester ? ' · Term ' . $invoice->semester : '')" :title="'Invoice ' . $invoice->number" :subtitle="$invoice->student->user->name . ' · ' . $invoice->student->student_id">
    <x-status-badge :status="$invoice->status" />
</x-page-header>
<div class="grid gap-6 xl:grid-cols-[1fr_22rem]">
    <div class="space-y-6">
        <section class="table-wrap"><table class="data-table"><thead><tr><th>Item</th><th>Type</th><th class="num">Amount</th></tr></thead><tbody>
            @foreach($invoice->items as $item)<tr><td>{{ $item->description }}</td><td><span class="badge-secondary">{{ ucfirst($item->kind) }}</span></td><td class="num">{{ number_format((float) $item->amount, 2) }}</td></tr>@endforeach
            <tr><td colspan="2" class="font-semibold text-ink">Total</td><td class="num font-semibold text-ink">{{ $currency }} {{ number_format((float) $invoice->total, 2) }}</td></tr>
            <tr><td colspan="2">Verified payments</td><td class="num">{{ number_format((float) $invoice->amount_paid, 2) }}</td></tr>
            <tr><td colspan="2" class="font-semibold text-ink">Balance</td><td class="num font-display text-lg font-semibold">{{ $currency }} {{ number_format($invoice->balance(), 2) }}</td></tr>
        </tbody></table></section>
        <section class="card"><div class="card-header"><h2 class="card-title">Payments</h2></div>
            <div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Reference</th><th>Method</th><th class="num">Amount</th><th>Status</th><th>Receipt</th></tr></thead><tbody>
                @forelse($invoice->payments as $p)
                    <tr><td>{{ $p->reference }}<span class="block text-xs text-ink-muted">paid {{ $p->paid_on->format('j M Y') }} · by {{ $p->submitter?->name ?? '—' }}</span></td><td>{{ $methods[$p->method] ?? $p->method }}</td><td class="num">{{ number_format((float) $p->amount, 2) }}</td><td><x-status-badge :status="$p->status" />@if($p->verifier)<span class="block text-xs text-ink-muted">{{ $p->verifier->name }}</span>@endif</td><td class="text-xs">{{ $p->receipt_number ?? '—' }}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-ink-muted">No payments yet.</td></tr>
                @endforelse
            </tbody></table></div>
        </section>
    </div>
    <aside class="space-y-6">
        @if($invoice->status !== 'cancelled')
        <form method="POST" action="{{ route('finance.invoices.payments', $invoice) }}" class="card card-body space-y-3">@csrf
            <h2 class="card-title">Record payment received</h2>
            <p class="text-xs text-ink-muted">Saved as pending. Verify it once it appears on the bank statement.</p>
            <input name="amount" type="number" step="0.01" min="1" class="form-input" placeholder="Amount" required aria-label="Amount">
            <select name="method" class="form-input" aria-label="Method">@foreach($methods as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
            <input name="reference" class="form-input" placeholder="Bank / teller reference" required aria-label="Reference">
            <input name="paid_on" type="date" max="{{ now()->toDateString() }}" class="form-input" required aria-label="Date paid">
            <button class="btn-primary w-full">Record</button>
        </form>
        <form method="POST" action="{{ route('finance.invoices.adjust', $invoice) }}" class="card card-body space-y-3">@csrf
            <h2 class="card-title">Discount, scholarship or extra charge</h2>
            <select name="kind" class="form-input" aria-label="Type"><option value="scholarship">Scholarship</option><option value="discount">Discount</option><option value="charge">Additional charge</option></select>
            <input name="description" class="form-input" placeholder="Description" required aria-label="Description">
            <input name="amount" type="number" step="0.01" min="0.01" class="form-input" placeholder="Amount" required aria-label="Amount">
            <button class="btn-secondary w-full">Apply</button>
        </form>
        <form method="POST" action="{{ route('finance.invoices.cancel', $invoice) }}" class="card card-body space-y-3" onsubmit="return confirm('Cancel this invoice?')">@csrf
            <h2 class="card-title">Cancel invoice</h2>
            <input name="reason" class="form-input" placeholder="Reason" required aria-label="Reason">
            <button class="btn-ghost w-full text-danger-700">Cancel invoice</button>
        </form>
        @endif
    </aside>
</div>
@endsection
