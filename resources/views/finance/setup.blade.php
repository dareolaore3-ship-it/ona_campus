@extends('layouts.app')
@section('title', 'Fee setup')
@php($breadcrumbs = ['Finance' => route('finance.index'), 'Fee setup' => null])
@section('content')
<x-page-header eyebrow="Bursary" title="Fee setup & invoicing" subtitle="Define fee categories and who pays how much, then issue invoices. Discounts and scholarships are added per invoice." />
<div class="grid gap-6 xl:grid-cols-[20rem_1fr]">
    <section class="card card-body" aria-labelledby="cat-h">
        <h2 id="cat-h" class="card-title mb-3">Categories</h2>
        <ul class="mb-4 space-y-1 text-sm" role="list">@forelse($categories as $c)<li class="flex justify-between rounded px-2 py-1.5 hover:bg-paper"><span>{{ $c->name }}</span></li>@empty<li class="text-ink-muted">None yet.</li>@endforelse</ul>
        <form method="POST" action="{{ route('finance.categories.store') }}" class="space-y-2">@csrf<label class="form-label" for="cn">New category</label><input id="cn" name="name" class="form-input" required placeholder="Tuition"><button class="btn-secondary w-full">Add category</button></form>
    </section>
    <section class="card" aria-labelledby="st-h">
        <div class="card-header"><h2 id="st-h" class="card-title">Fee structures</h2></div>
        <div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Category</th><th>Applies to</th><th>Session · term</th><th class="num">Amount</th><th>Due</th><th></th></tr></thead><tbody>
            @forelse($structures as $s)
                <tr><td class="font-medium text-ink">{{ $s->category->name }}</td><td class="text-xs">{{ $s->programme?->name ?? 'All programmes' }} · {{ $s->department?->name ?? 'all departments' }} · {{ $s->level ? 'level ' . $s->level : 'all levels' }}</td><td>{{ $s->academic_year }}{{ $s->semester ? ' · ' . $s->semester : '' }}</td><td class="num">{{ $currency }} {{ number_format((float) $s->amount, 2) }}</td><td class="text-xs">{{ $s->due_date?->format('j M Y') }}</td>
                    <td><form method="POST" action="{{ route('finance.structures.destroy', $s) }}" onsubmit="return confirm('Remove this fee structure?')">@csrf @method('DELETE')<button class="btn-ghost btn-sm" aria-label="Remove"><x-icon name="trash-2" class="h-4 w-4" /></button></form></td></tr>
            @empty
                <tr><td colspan="6" class="text-center text-ink-muted">No fee structures yet.</td></tr>
            @endforelse
        </tbody></table></div>
        <form method="POST" action="{{ route('finance.structures.store') }}" class="grid gap-3 border-t border-line p-5 sm:grid-cols-2 lg:grid-cols-4">@csrf
            <div><label class="form-label" for="fc">Category</label><select id="fc" name="fee_category_id" class="form-input" required>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div><label class="form-label" for="am">Amount ({{ $currency }})</label><input id="am" name="amount" type="number" step="0.01" min="0" class="form-input" required></div>
            <div><label class="form-label" for="ay">Session</label><input id="ay" name="academic_year" class="form-input" value="{{ $year }}" pattern="\d{4}-\d{4}" required></div>
            <div><label class="form-label" for="sm">Term</label><select id="sm" name="semester" class="form-input"><option value="">Whole session</option><option>1</option><option>2</option><option>3</option></select></div>
            <div><label class="form-label" for="pg">Programme</label><select id="pg" name="programme_id" class="form-input"><option value="">All</option>@foreach($programmes as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            <div><label class="form-label" for="dp">Department</label><select id="dp" name="department_id" class="form-input"><option value="">All</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
            <div><label class="form-label" for="lv">Level</label><select id="lv" name="level" class="form-input"><option value="">All</option>@foreach(range(1,6) as $l)<option>{{ $l }}</option>@endforeach</select></div>
            <div><label class="form-label" for="dd">Due date</label><input id="dd" name="due_date" type="date" class="form-input"></div>
            <div class="sm:col-span-2 lg:col-span-4"><button class="btn-primary" @disabled($categories->isEmpty())>Add fee structure</button></div>
        </form>
    </section>
</div>
<form method="POST" action="{{ route('finance.invoices.generate') }}" class="card mt-6 grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-5">@csrf
    <div class="sm:col-span-2 lg:col-span-5"><h2 class="card-title">Issue invoices</h2><p class="text-sm text-ink-muted">Creates one invoice per active student from the matching fee structures. Students who already have an invoice for the period are skipped, so it is safe to run again.</p></div>
    <div><label class="form-label" for="g-ay">Session</label><input id="g-ay" name="academic_year" class="form-input" value="{{ $year }}" required></div>
    <div><label class="form-label" for="g-sm">Term</label><select id="g-sm" name="semester" class="form-input"><option value="">Whole session</option><option>1</option><option>2</option><option>3</option></select></div>
    <div><label class="form-label" for="g-dp">Department</label><select id="g-dp" name="department_id" class="form-input"><option value="">All</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
    <div><label class="form-label" for="g-lv">Level</label><select id="g-lv" name="level" class="form-input"><option value="">All</option>@foreach(range(1,6) as $l)<option>{{ $l }}</option>@endforeach</select></div>
    <div class="flex items-end"><button class="btn-accent w-full">Issue invoices</button></div>
</form>
@endsection
