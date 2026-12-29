<x-guest-layout>
    <div class="mb-8">
        <p class="text-xs font-bold uppercase tracking-[.2em] text-primary-700">{{ brand_name() }}</p>
        <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-slate-900">Lecturer registration</h1>
        <p class="mt-3 text-sm leading-6 text-slate-500">Submit your teaching profile to join the university platform.</p>
    </div>
    <form method="POST" action="{{ route('register.lecturer.submit') }}" class="space-y-5">
        @csrf
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2"><x-input-label for="name" :value="__('Full name')" /><x-text-input id="name" name="name" value="{{ old('name') }}" class="form-input mt-1 block w-full" required autofocus autocomplete="name" /><x-input-error :messages="$errors->get('name')" class="mt-2" /></div>
            <div><x-input-label for="email" :value="__('Email address')" /><x-text-input id="email" name="email" type="email" value="{{ old('email') }}" class="form-input mt-1 block w-full" required autocomplete="email" /><x-input-error :messages="$errors->get('email')" class="mt-2" /></div>
            <div><x-input-label for="phone" :value="__('Phone')" /><x-text-input id="phone" name="phone" value="{{ old('phone') }}" class="form-input mt-1 block w-full" autocomplete="tel" /><x-input-error :messages="$errors->get('phone')" class="mt-2" /></div>
            <div class="sm:col-span-2"><x-input-label for="university_id" :value="__('University')" /><select id="university_id" name="university_id" class="form-input mt-1 block w-full" required><option value="">Select university</option>@foreach($universities as $university)<option value="{{ $university->id }}" @selected(old('university_id') == $university->id)>{{ $university->name }}</option>@endforeach</select><x-input-error :messages="$errors->get('university_id')" class="mt-2" /></div>
            <div><x-input-label for="employee_id" :value="__('Employee ID')" /><x-text-input id="employee_id" name="employee_id" value="{{ old('employee_id') }}" class="form-input mt-1 block w-full" required /><x-input-error :messages="$errors->get('employee_id')" class="mt-2" /></div>
            <div><x-input-label for="department_id" :value="__('Department ID')" /><x-text-input id="department_id" name="department_id" value="{{ old('department_id') }}" class="form-input mt-1 block w-full" required /><x-input-error :messages="$errors->get('department_id')" class="mt-2" /></div>
            <div><x-input-label for="qualification" :value="__('Qualification')" /><x-text-input id="qualification" name="qualification" value="{{ old('qualification') }}" class="form-input mt-1 block w-full" /></div>
            <div><x-input-label for="specialization" :value="__('Specialization')" /><x-text-input id="specialization" name="specialization" value="{{ old('specialization') }}" class="form-input mt-1 block w-full" /></div>
            <div><x-input-label for="employment_type" :value="__('Employment type')" /><select id="employment_type" name="employment_type" class="form-input mt-1 block w-full" required>@foreach(['full_time','part_time','visiting','contract'] as $type)<option value="{{ $type }}" @selected(old('employment_type', 'full_time') === $type)>{{ ucfirst(str_replace('_',' ',$type)) }}</option>@endforeach</select><x-input-error :messages="$errors->get('employment_type')" class="mt-2" /></div>
            <div><x-input-label for="password" :value="__('Password')" /><x-text-input id="password" name="password" type="password" class="form-input mt-1 block w-full" required autocomplete="new-password" /><x-input-error :messages="$errors->get('password')" class="mt-2" /></div>
            <div><x-input-label for="password_confirmation" :value="__('Confirm password')" /><x-text-input id="password_confirmation" name="password_confirmation" type="password" class="form-input mt-1 block w-full" required autocomplete="new-password" /><x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" /></div>
        </div>
        <button class="btn-primary w-full" type="submit">Submit registration</button>
    </form>
    <p class="mt-8 text-center text-sm text-slate-500">Already have an account? <a href="{{ route('login') }}" class="font-semibold text-primary-700 hover:text-primary-800">Sign in</a></p>
</x-guest-layout>
