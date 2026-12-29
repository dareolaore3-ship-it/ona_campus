@extends('layouts.app')
@section('title', 'Recorded fees · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="My children" title="Recorded fees" subtitle="Every fee invoiced to your approved children and what the bursary has verified against it.">
        <a href="{{ route('parent.fees') }}" class="btn-primary"><x-icon name="receipt" class="h-4 w-4" /> Invoices &amp; pay</a>
    </x-page-header>

    @if($children->isNotEmpty())
        <form method="GET" class="flex flex-wrap items-end gap-3" aria-label="Choose child">
            <div class="min-w-[16rem]"><label class="form-label" for="student_id">Child</label><select id="student_id" name="student_id" class="form-input"><option value="">All children</option>@foreach($children as $child)<option value="{{ $child->id }}" @selected($selectedChild?->id === $child->id)>{{ $child->user?->name }} · {{ $child->student_id }}</option>@endforeach</select></div>
            <button class="btn-secondary" type="submit">Show</button>
        </form>
    @endif

    <section aria-label="Summary" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-stat label="Billed" :value="money_exact($summary['total_due'])" icon="receipt" />
        <x-stat label="Paid" :value="money_exact($summary['total_paid'])" icon="wallet" />
        <x-stat label="Outstanding" :value="money_exact($summary['total_balance'])" icon="hourglass" tone="accent" />
        <x-stat label="Overdue items" :value="number_format($summary['overdue_count'])" icon="triangle-alert" />
    </section>

    @if($payments->isEmpty())
        <x-empty :title="$children->isEmpty() ? 'No approved children are linked to this account.' : 'No payment records are available for the selected child.'" icon="receipt" />
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Recorded fees</caption>
                <thead><tr><th scope="col">Child</th><th scope="col">Fee</th><th scope="col" class="num">Amount</th><th scope="col" class="num">Paid</th><th scope="col" class="num">Balance</th><th scope="col">Status</th><th scope="col">Due</th><th scope="col">Reference</th></tr></thead>
                <tbody>
                    @foreach($payments as $invoice)
                        <tr>
                            <td><span class="font-medium text-ink">{{ $invoice->student?->user?->name }}</span><span class="block font-mono text-xs text-ink-muted">{{ $invoice->student?->student_id }}</span></td>
                            <td><span>{{ $invoice->label() }}</span><span class="block text-xs text-ink-muted">{{ $invoice->academic_year ?? 'No session' }}@if($invoice->semester) · Sem {{ $invoice->semester }}@endif</span></td>
                            <td class="num">{{ money_exact($invoice->total) }}</td>
                            <td class="num">{{ money_exact($invoice->amount_paid) }}</td>
                            <td class="num font-medium text-ink">{{ money_exact($invoice->balance()) }}</td>
                            <td><span class="badge-{{ $invoice->statusTone() }}">{{ $invoice->statusLabel() }}</span></td>
                            <td class="whitespace-nowrap">{{ $invoice->due_date?->format('j M Y') ?? '—' }}</td>
                            <td class="whitespace-nowrap font-mono text-xs">{{ $invoice->referenceLabel() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $payments->links() }}
    @endif
</div>
@endsection
