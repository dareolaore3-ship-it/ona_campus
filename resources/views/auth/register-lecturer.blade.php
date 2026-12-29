<x-guest-layout>
    <x-auth-heading eyebrow="Staff registration" title="Lecturer registration" lead="Submit your teaching profile. Your institution reviews it before your account is activated." />
    <form method="POST" action="{{ route('register.lecturer.submit') }}" class="space-y-5">
        @csrf
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2"><x-input-label for="name" :value="__('Full name')" /><x-text-input id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" /><x-input-error :messages="$errors->get('name')" /></div>
            <div><x-input-label for="email" :value="__('Email address')" /><x-text-input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" /><x-input-error :messages="$errors->get('email')" /></div>
            <div><x-input-label for="phone" :value="__('Phone')" /><x-text-input id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" /><x-input-error :messages="$errors->get('phone')" /></div>
            <div class="sm:col-span-2"><x-input-label for="university_id" :value="__('University')" /><select id="university_id" name="university_id" required><option value="">Select university</option>@foreach($universities as $university)<option value="{{ $university->id }}" @selected(old('university_id') == $university->id)>{{ $university->name }}</option>@endforeach</select><x-input-error :messages="$errors->get('university_id')" /></div>
            <div><x-input-label for="employee_id" :value="__('Employee ID')" /><x-text-input id="employee_id" name="employee_id" value="{{ old('employee_id') }}" required /><x-input-error :messages="$errors->get('employee_id')" /></div>
            <div><x-input-label for="department_id" :value="__('Department ID')" /><x-text-input id="department_id" name="department_id" value="{{ old('department_id') }}" required /><x-input-error :messages="$errors->get('department_id')" /></div>
            <div><x-input-label for="qualification" :value="__('Qualification')" /><x-text-input id="qualification" name="qualification" value="{{ old('qualification') }}" /></div>
            <div><x-input-label for="specialization" :value="__('Specialization')" /><x-text-input id="specialization" name="specialization" value="{{ old('specialization') }}" /></div>
            <div><x-input-label for="employment_type" :value="__('Employment type')" /><select id="employment_type" name="employment_type" required>@foreach(['full_time','part_time','visiting','contract'] as $type)<option value="{{ $type }}" @selected(old('employment_type', 'full_time') === $type)>{{ ucfirst(str_replace('_',' ',$type)) }}</option>@endforeach</select><x-input-error :messages="$errors->get('employment_type')" /></div>
            <div><x-input-label for="password" :value="__('Password')" /><x-text-input id="password" name="password" type="password" required autocomplete="new-password" /><x-input-error :messages="$errors->get('password')" /></div>
            <div><x-input-label for="password_confirmation" :value="__('Confirm password')" /><x-text-input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" /><x-input-error :messages="$errors->get('password_confirmation')" /></div>
        </div>
        <button class="btn-primary btn-lg w-full" type="submit">Submit registration</button>
    </form>
    <p class="mt-8 border-t border-line pt-6 text-sm text-ink-muted">Already have an account? <a href="{{ route('login') }}" class="link">Sign in</a></p>
</x-guest-layout>
