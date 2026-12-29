@extends('layouts.marketing')
@section('title', 'Apply · ' . $institution->name)
@include('institutions._chrome')
@section('content')
<section class="border-b border-line"><div class="mk-container py-14 sm:py-16">
    <p class="mk-eyebrow">Admissions · {{ $institution->name }}</p>
    <h1 class="mk-h1 mt-5 !text-5xl sm:!text-6xl">Apply for admission</h1>
    <p class="mk-lead">It takes about ten minutes. You will get a reference number to track your application.</p>
</div></section>
<section class="mk-section pt-10">
<div class="mk-container">
@if(! $open || $programmes->isEmpty())
    <x-empty title="Online applications are closed" icon="lock">{{ $institution->name }} is not accepting online applications at the moment. <a href="{{ route('institutions.show', $institution->slug) }}#contact" class="link">Send an enquiry</a> to ask about the next intake.</x-empty>
@else
<form method="POST" action="{{ route('institutions.apply.store', $institution->slug) }}" enctype="multipart/form-data" class="grid gap-8 lg:grid-cols-[1fr_20rem]">
    @csrf
    <div class="space-y-6">
        @if($errors->any())<div class="alert-danger" role="alert"><x-icon name="circle-alert" class="h-5 w-5 shrink-0" /><div><p class="font-semibold">Please check the highlighted fields.</p><ul class="mt-1 list-disc pl-5 text-xs">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>@endif
        <fieldset class="fieldset"><legend class="fieldset-legend"><span class="mk-index mr-2">01</span> Programme</legend>
            <label class="form-label" for="programme_id">Programme you are applying for</label>
            <select id="programme_id" name="programme_id" class="form-input" required>@foreach($programmes as $p)<option value="{{ $p->id }}" @selected((int) old('programme_id', request('programme')) === $p->id)>{{ $p->name }}{{ $p->award ? ' (' . $p->award . ')' : '' }}</option>@endforeach</select>
        </fieldset>
        <fieldset class="fieldset"><legend class="fieldset-legend"><span class="mk-index mr-2">02</span> About you</legend>
            <div class="field-grid">
                <div><label class="form-label" for="first_name">First name</label><input id="first_name" name="first_name" value="{{ old('first_name') }}" class="form-input" required maxlength="80" autocomplete="given-name"></div>
                <div><label class="form-label" for="last_name">Surname</label><input id="last_name" name="last_name" value="{{ old('last_name') }}" class="form-input" required maxlength="80" autocomplete="family-name"></div>
                <div><label class="form-label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" class="form-input" required autocomplete="email"><p class="form-help">Used to track your application and, if admitted, to set up your account.</p></div>
                <div><label class="form-label" for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone') }}" class="form-input" maxlength="30" autocomplete="tel"></div>
                <div><label class="form-label" for="date_of_birth">Date of birth</label><input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="form-input" max="{{ now()->subDay()->toDateString() }}"></div>
                <div><label class="form-label" for="previous_school">Previous school</label><input id="previous_school" name="previous_school" value="{{ old('previous_school') }}" class="form-input" maxlength="255"></div>
            </div>
        </fieldset>
        <fieldset class="fieldset"><legend class="fieldset-legend"><span class="mk-index mr-2">03</span> Parent or guardian <span class="font-normal text-ink-muted">(optional)</span></legend>
            <div class="field-grid">
                <div><label class="form-label" for="guardian_name">Name</label><input id="guardian_name" name="guardian_name" value="{{ old('guardian_name') }}" class="form-input" maxlength="255"></div>
                <div><label class="form-label" for="guardian_phone">Phone</label><input id="guardian_phone" name="guardian_phone" value="{{ old('guardian_phone') }}" class="form-input" maxlength="30"></div>
            </div>
        </fieldset>
        <fieldset class="fieldset"><legend class="fieldset-legend"><span class="mk-index mr-2">04</span> Statement and documents</legend>
            <label class="form-label" for="statement">Why this programme? <span class="font-normal text-ink-muted">(optional)</span></label>
            <textarea id="statement" name="statement" rows="5" maxlength="3000" class="form-input">{{ old('statement') }}</textarea>
            <div class="mt-5 space-y-3" x-data="{ rows: 1 }">
                <template x-for="i in rows" :key="i">
                    <div class="grid gap-3 rounded-md border border-dashed border-line p-3 sm:grid-cols-[12rem_1fr]">
                        <div><label class="form-label" :for="'dl'+i">Document</label><input :id="'dl'+i" name="document_labels[]" class="form-input" placeholder="e.g. O'Level result"></div>
                        <div><label class="form-label" :for="'df'+i">File</label><input :id="'df'+i" type="file" name="documents[]" accept=".pdf,.jpg,.jpeg,.png" class="block w-full pt-2 text-sm"></div>
                    </div>
                </template>
                <button type="button" class="btn-ghost btn-sm" x-show="rows < 4" @click="rows++"><x-icon name="plus" class="h-4 w-4" /> Add another document</button>
                <p class="form-help">PDF, JPG or PNG, up to 4 MB each, at most four. Documents are stored privately and seen only by the admissions office.</p>
            </div>
        </fieldset>
        <div class="hidden" aria-hidden="true"><label for="website">Leave empty</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
        <label class="flex items-start gap-3 rounded-md border border-line bg-white p-4 text-sm"><input type="checkbox" name="consent" value="1" class="form-check mt-0.5" required @checked(old('consent'))>
            <span>I confirm the information is accurate and agree that {{ $institution->name }} may process it to consider my application, as described in the <a href="{{ route('privacy') }}" class="link" target="_blank">privacy notice</a>.</span></label>
        <button class="btn-primary btn-lg">Submit application <x-icon name="send" class="h-4 w-4" /></button>
    </div>
    <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
        <div class="card p-5"><h2 class="font-semibold">What happens next</h2>
            <ol class="mt-3 space-y-3 text-sm text-ink-soft">
                <li class="flex gap-3"><span class="mk-index">1</span>You get a reference number straight away.</li>
                <li class="flex gap-3"><span class="mk-index">2</span>The admissions office reviews your application and documents.</li>
                <li class="flex gap-3"><span class="mk-index">3</span>Track the decision with your reference and email. If admitted, download your letter there.</li>
            </ol></div>
        <a href="{{ route('admissions.track') }}" class="card card-hover flex items-center justify-between p-5 text-sm font-medium">Track an existing application <x-icon name="arrow-right" class="h-4 w-4" /></a>
    </aside>
</form>
@endif
</div>
</section>
@endsection
