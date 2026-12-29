@extends('layouts.app')
@section('title', 'Payment history · ' . institution_name())
@section('content')
<div class="space-y-6">
    <x-page-header eyebrow="Money" title="Payment history" subtitle="Fee obligations and payments the bursary has recorded for you. Nothing is charged on this page.">
        <a href="{{ route('student.fees') }}" class="btn-primary"><x-icon name="receipt" class="h-4 w-4" /> Invoices &amp; pay</a>
    </x-page-header>

    <section aria-label="Summary" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-stat label="Billed" :value="money_exact($summary['total_due'])" icon="receipt" />
        <x-stat label="Paid" :value="money_exact($summary['total_paid'])" icon="wallet" />
        <x-stat label="Balance" :value="money_exact($summary['balance'])" icon="hourglass" tone="accent" />
        <x-stat label="Overdue items" :value="number_format($summary['overdue_count'])" icon="triangle-alert" />
    </section>

    @if($payments->isEmpty())
        <x-empty title="No fee records are available for this academic session." icon="receipt">Invoices issued to you are on the <a href="{{ route('student.fees') }}" class="link">Fees</a> page.</x-empty>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Recorded fees and payments</caption>
                <thead><tr><th scope="col">Fee</th><th scope="col">Reference</th><th scope="col" class="num">Amount</th><th scope="col" class="num">Paid</th><th scope="col" class="num">Balance</th><th scope="col">Status</th><th scope="col">Paid on</th></tr></thead>
                <tbody>
                    @foreach($payments as $payment)
                        <tr>
                            <td><span class="font-medium capitalize text-ink">{{ $payment->type }}</span><span class="block text-xs text-ink-muted">{{ $payment->academic_year ?? 'No session' }}@if($payment->semester) · Semester {{ $payment->semester }}@endif</span></td>
                            <td class="whitespace-nowrap font-mono text-xs">{{ $payment->reference_number ?? $payment->transaction_id }}</td>
                            <td class="num">{{ money_exact($payment->amount) }}</td>
                            <td class="num">{{ money_exact($payment->paid_amount) }}</td>
                            <td class="num font-medium text-ink">{{ money_exact($payment->balance) }}</td>
                            <td><span class="badge-{{ $payment->getStatusColor() }}">{{ $payment->getStatusLabel() }}</span></td>
                            <td class="whitespace-nowrap">{{ $payment->paid_date?->format('j M Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $payments->links() }}
    @endif
</div>
@endsection
