@extends('layouts.app')
@section('title', 'Fees & payments')
@php($breadcrumbs = ['Fees & payments' => null])
@section('content')
<x-page-header eyebrow="Account" title="Fees & payments" subtitle="Invoices, what has been verified, and what is still outstanding. A payment you submit shows as “pending” until the bursary confirms it with the bank." />
@php($first = $invoices->first())
@php($inst = $institution ?? $first?->student?->university)
@if($inst && $inst->setting('bank_payment_instructions'))
    <section class="notice-card mb-6"><h2 class="font-semibold">How to pay {{ $inst->name }}</h2><p class="mt-1 whitespace-pre-line text-sm text-ink-soft">{{ $inst->setting('bank_payment_instructions') }}</p></section>
@endif
@forelse($invoices as $invoice)
    @php($cur = $invoice->student->university?->setting('currency') ?? 'NGN')
    <section class="card mb-6" aria-labelledby="inv-{{ $invoice->id }}">
        <div class="card-header flex-wrap">
            <div><h2 id="inv-{{ $invoice->id }}" class="card-title">{{ $invoice->number }} @if(! $student)<span class="font-normal text-ink-muted">· {{ $invoice->student->user->name }}</span>@endif</h2><p class="text-xs text-ink-muted">{{ $invoice->academic_year }}@if($invoice->semester) · Term {{ $invoice->semester }}@endif @if($invoice->due_date) · due {{ $invoice->due_date->format('j M Y') }}@endif</p></div>
            <div class="flex items-center gap-2">@if($invoice->isOverdue())<span class="badge-danger">Overdue</span>@endif<x-status-badge :status="$invoice->status" /></div>
        </div>
        <div class="grid gap-6 p-5 lg:grid-cols-[1fr_20rem]">
            <div>
                <table class="data-table"><tbody>
                    @foreach($invoice->items as $item)<tr><td>{{ $item->description }} @if($item->kind !== 'charge')<span class="badge-accent ml-1">{{ ucfirst($item->kind) }}</span>@endif</td><td class="num">{{ $cur }} {{ number_format((float) $item->amount, 2) }}</td></tr>@endforeach
                    <tr><td class="font-semibold text-ink">Total</td><td class="num font-semibold text-ink">{{ $cur }} {{ number_format((float) $invoice->total, 2) }}</td></tr>
                    <tr><td>Verified payments</td><td class="num">{{ $cur }} {{ number_format((float) $invoice->amount_paid, 2) }}</td></tr>
                    <tr><td class="font-semibold text-ink">Balance</td><td class="num font-display text-lg font-semibold text-ink">{{ $cur }} {{ number_format($invoice->balance(), 2) }}</td></tr>
                </tbody></table>
                @if($invoice->payments->isNotEmpty())
                    <h3 class="mt-5 text-sm font-semibold">Payment history</h3>
                    <ul class="mt-2 divide-y divide-line text-sm" role="list">
                        @foreach($invoice->payments as $p)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2"><span>{{ $cur }} {{ number_format((float) $p->amount, 2) }} · {{ \App\Models\FeePayment::METHODS[$p->method] ?? $p->method }} · ref {{ $p->reference }}<span class="block text-xs text-ink-muted">paid {{ $p->paid_on->format('j M Y') }}@if($p->review_note) · {{ $p->review_note }}@endif</span></span>
                                <span class="flex items-center gap-2"><x-status-badge :status="$p->status" />@if($p->status === 'verified')<a href="{{ route($receiptRoute, $p) }}" class="btn-ghost btn-sm"><x-icon name="receipt" class="h-4 w-4" /> Receipt {{ $p->receipt_number }}</a>@endif</span></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            @if(in_array($invoice->status, ['unpaid', 'partial'], true))
                <form method="POST" action="{{ route($submitRoute, $invoice) }}" enctype="multipart/form-data" class="space-y-3 rounded-md bg-paper p-4">
                    @csrf
                    <h3 class="text-sm font-semibold">I have paid — submit details</h3>
                    <div><label class="form-label" for="a-{{ $invoice->id }}">Amount ({{ $cur }})</label><input id="a-{{ $invoice->id }}" name="amount" type="number" step="0.01" min="1" max="{{ $invoice->balance() }}" class="form-input" required></div>
                    <div><label class="form-label" for="m-{{ $invoice->id }}">Method</label><select id="m-{{ $invoice->id }}" name="method" class="form-input">@foreach(\App\Models\FeePayment::METHODS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                    <div><label class="form-label" for="r-{{ $invoice->id }}">Bank / teller reference</label><input id="r-{{ $invoice->id }}" name="reference" class="form-input" required maxlength="100"></div>
                    <div><label class="form-label" for="d-{{ $invoice->id }}">Date paid</label><input id="d-{{ $invoice->id }}" name="paid_on" type="date" max="{{ now()->toDateString() }}" class="form-input" required></div>
                    <div><label class="form-label" for="e-{{ $invoice->id }}">Proof (PDF/JPG/PNG, max 4 MB)</label><input id="e-{{ $invoice->id }}" name="evidence" type="file" accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-sm"></div>
                    <button class="btn-primary w-full">Submit for verification</button>
                </form>
            @endif
        </div>
    </section>
@empty
    <x-empty title="No invoices yet" icon="wallet">Invoices issued by the bursary appear here.</x-empty>
@endforelse
@endsection
