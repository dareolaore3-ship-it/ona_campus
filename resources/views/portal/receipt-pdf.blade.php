<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>Receipt {{ $payment->receipt_number }}</title>
<style>body{font-family:DejaVu Sans,Arial,sans-serif;font-size:12px;color:#0B1630;margin:28px}h1{font-size:18px;margin:0}.muted{color:#4A5872}table{width:100%;border-collapse:collapse;margin-top:14px}td{padding:6px;border-bottom:1px solid #DFE5EE}.r{text-align:right}.big{font-size:16px;font-weight:bold}.bar{border-top:3px solid #2149D8;margin:10px 0}</style></head><body>
@php($cur = $institution->setting('currency'))
<h1>{{ $institution->name }}</h1><p class="muted">Official payment receipt</p><div class="bar"></div>
<table>
<tr><td>Receipt number</td><td class="r big">{{ $payment->receipt_number }}</td></tr>
<tr><td>Student</td><td class="r">{{ $payment->invoice->student->user->name }} ({{ $payment->invoice->student->student_id }})</td></tr>
<tr><td>Invoice</td><td class="r">{{ $payment->invoice->number }} · {{ $payment->invoice->academic_year }}</td></tr>
<tr><td>Amount received</td><td class="r big">{{ $cur }} {{ number_format((float) $payment->amount, 2) }}</td></tr>
<tr><td>Method / reference</td><td class="r">{{ \App\Models\FeePayment::METHODS[$payment->method] ?? $payment->method }} · {{ $payment->reference }}</td></tr>
<tr><td>Date paid</td><td class="r">{{ $payment->paid_on->format('j F Y') }}</td></tr>
<tr><td>Verified</td><td class="r">{{ $payment->verified_at->format('j F Y H:i') }} by {{ $payment->verifier?->name }}</td></tr>
<tr><td>Current invoice balance</td><td class="r">{{ $cur }} {{ number_format($payment->invoice->balance(), 2) }}</td></tr>
</table>
<p class="muted" style="margin-top:20px">This receipt was issued after the payment was verified by the institution's bursary.</p>
</body></html>
