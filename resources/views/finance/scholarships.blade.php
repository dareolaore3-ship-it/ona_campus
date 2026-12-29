@extends('layouts.app')
@section('title', 'Scholarships & discounts · ' . institution_name())
@section('content')
<x-page-header eyebrow="Finance" title="Scholarships & discounts" subtitle="Define an award once, then apply it to a student's invoice. The credit appears as its own line, never exceeds the balance, and is logged.">
    <a href="{{ route('finance.index') }}" class="btn-ghost"><x-icon name="arrow-left" class="h-4 w-4" /> Finance</a>
</x-page-header>
<div class="grid gap-6 xl:grid-cols-[1fr_22rem]">
    <div class="space-y-8">
        <section aria-labelledby="sch-title">
            <h2 id="sch-title" class="section-title mb-3">Awards on offer</h2>
            @if($scholarships->isEmpty())
                <x-empty title="No scholarships or discounts yet" icon="award" />
            @else
                <div class="table-wrap"><table class="data-table">
                    <thead><tr><th>Name</th><th>Type</th><th>Value</th><th class="num">Awarded</th><th>Status</th><th></th></tr></thead>
                    <tbody>@foreach($scholarships as $s)
                        <tr><td class="font-medium text-ink">{{ $s->name }}@if($s->criteria)<span class="block text-xs font-normal text-ink-muted">{{ \Illuminate\Support\Str::limit($s->criteria, 90) }}</span>@endif</td>
                        <td>{{ ucfirst($s->kind) }}</td>
                        <td class="tabular-nums">{{ $s->value_type === 'percent' ? rtrim(rtrim($s->value, '0'), '.') . '%' : $currency . ' ' . number_format((float) $s->value, 2) }}</td>
                        <td class="num">{{ $s->awards_count }} · {{ $currency }} {{ number_format((float) $s->awards_sum_amount, 2) }}</td>
                        <td>@if($s->is_active)<span class="badge-success">Open</span>@else<span class="badge-secondary">Closed</span>@endif</td>
                        <td class="text-right"><form method="POST" action="{{ route('finance.scholarships.toggle', $s) }}">@csrf<button class="btn-ghost btn-sm" type="submit">{{ $s->is_active ? 'Close' : 'Reopen' }}</button></form></td></tr>
                    @endforeach</tbody>
                </table></div>
            @endif
        </section>
        <section aria-labelledby="aw-title">
            <h2 id="aw-title" class="section-title mb-3">Recent awards</h2>
            @if($awards->isEmpty())
                <x-empty title="Nothing awarded yet" icon="hand-coins" />
            @else
                <div class="table-wrap"><table class="data-table">
                    <thead><tr><th>Student</th><th>Award</th><th>Invoice</th><th class="num">Credit</th><th>Date</th></tr></thead>
                    <tbody>@foreach($awards as $a)
                        <tr><td class="font-medium text-ink">{{ $a->student?->user?->name }}</td><td>{{ $a->scholarship?->name }}</td><td>@if($a->invoice)<a class="link" href="{{ route('finance.invoices.show', $a->invoice) }}">{{ $a->invoice->number }}</a>@endif</td><td class="num">{{ number_format((float) $a->amount, 2) }}</td><td>{{ $a->created_at->format('j M Y') }}</td></tr>
                    @endforeach</tbody>
                </table></div>
            @endif
        </section>
    </div>
    <aside class="space-y-6">
        <form method="POST" action="{{ route('finance.scholarships.award') }}" class="card">@csrf
            <div class="card-header"><h2 class="card-title">Apply to an invoice</h2></div>
            <div class="card-body space-y-3">
                <div><label class="form-label" for="aw-s">Award</label><select id="aw-s" name="scholarship_id" class="form-input" required>@foreach($scholarships->where('is_active', true) as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>@error('scholarship_id')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="aw-i">Invoice number</label><input id="aw-i" name="invoice_number" class="form-input" required value="{{ old('invoice_number') }}" placeholder="INV-…">@error('invoice_number')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="aw-n">Note</label><input id="aw-n" name="note" class="form-input" maxlength="500"></div>
                <button class="btn-primary w-full" type="submit">Apply award</button>
            </div>
        </form>
        <form method="POST" action="{{ route('finance.scholarships.store') }}" class="card">@csrf
            <div class="card-header"><h2 class="card-title">New scholarship or discount</h2></div>
            <div class="card-body space-y-3">
                <div><label class="form-label" for="sc-n">Name</label><input id="sc-n" name="name" class="form-input" required>@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div class="grid grid-cols-2 gap-3"><div><label class="form-label" for="sc-k">Type</label><select id="sc-k" name="kind" class="form-input"><option value="scholarship">Scholarship</option><option value="discount">Discount</option></select></div>
                <div><label class="form-label" for="sc-t">Value is</label><select id="sc-t" name="value_type" class="form-input"><option value="percent">% of fees</option><option value="fixed">Fixed amount</option></select></div></div>
                <div><label class="form-label" for="sc-v">Value</label><input id="sc-v" type="number" step="0.01" min="0.01" name="value" class="form-input" required>@error('value')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="sc-c">Criteria</label><textarea id="sc-c" name="criteria" rows="2" class="form-input"></textarea></div>
                <button class="btn-secondary w-full" type="submit">Create</button>
            </div>
        </form>
    </aside>
</div>
@endsection
