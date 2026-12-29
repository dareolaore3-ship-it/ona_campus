{{-- Institution details fields; expects $university (may be a new model) and $admins. --}}
@php $field = fn ($name) => old($name, $university->{$name}); @endphp
<fieldset class="fieldset">
    <legend class="fieldset-legend">Identity</legend>
    <div class="field-grid">
        <div class="sm:col-span-2"><label class="form-label" for="name">Name</label><x-text-input id="name" name="name" :value="$field('name')" required autocomplete="organization" /><x-input-error :messages="$errors->get('name')" /></div>
        <div><label class="form-label" for="code">Code</label><x-text-input id="code" name="code" :value="$field('code')" required class="uppercase" aria-describedby="code-help" /><p id="code-help" class="form-help">Short and unique, e.g. UNILAG. Used in student numbers unless a prefix is set.</p><x-input-error :messages="$errors->get('code')" /></div>
        <div><label class="form-label" for="status">Status</label>
            <select id="status" name="status" class="form-input">
                @foreach(['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended (members are signed out)'] as $value => $label)<option value="{{ $value }}" @selected($field('status') === $value || (! $university->exists && ! old('status') && $value === 'active'))>{{ $label }}</option>@endforeach
            </select><x-input-error :messages="$errors->get('status')" /></div>
        <div class="sm:col-span-2"><label class="form-label" for="admin_id">Administrator</label>
            <select id="admin_id" name="admin_id" class="form-input" aria-describedby="admin-help">
                <option value="">Not assigned yet</option>
                @foreach($admins as $admin)<option value="{{ $admin->id }}" @selected((string) $field('admin_id') === (string) $admin->id)>{{ $admin->name }} · {{ $admin->email }}</option>@endforeach
            </select>
            <p id="admin-help" class="form-help">Active institution-administrator accounts not attached to another institution.</p><x-input-error :messages="$errors->get('admin_id')" /></div>
    </div>
</fieldset>
<fieldset class="fieldset">
    <legend class="fieldset-legend">Contact &amp; location</legend>
    <div class="field-grid">
        <div><label class="form-label" for="email">Email</label><x-text-input id="email" type="email" name="email" :value="$field('email')" autocomplete="email" /><x-input-error :messages="$errors->get('email')" /></div>
        <div><label class="form-label" for="phone">Phone</label><x-text-input id="phone" type="tel" name="phone" :value="$field('phone')" autocomplete="tel" /><x-input-error :messages="$errors->get('phone')" /></div>
        <div class="sm:col-span-2"><label class="form-label" for="website">Website</label><x-text-input id="website" type="url" name="website" :value="$field('website')" placeholder="https://" autocomplete="url" /><x-input-error :messages="$errors->get('website')" /></div>
        <div class="sm:col-span-2"><label class="form-label" for="address">Address</label><textarea id="address" name="address" rows="2" class="form-input" autocomplete="street-address">{{ $field('address') }}</textarea></div>
        <div><label class="form-label" for="city">City</label><x-text-input id="city" name="city" :value="$field('city')" autocomplete="address-level2" /></div>
        <div><label class="form-label" for="state">State</label><x-text-input id="state" name="state" :value="$field('state')" autocomplete="address-level1" /></div>
        <div><label class="form-label" for="country">Country</label><x-text-input id="country" name="country" :value="$field('country') ?? 'Nigeria'" autocomplete="country-name" /></div>
    </div>
</fieldset>
<fieldset class="fieldset">
    <legend class="fieldset-legend">About</legend>
    <label class="form-label" for="description">Description</label>
    <textarea id="description" name="description" rows="3" class="form-input">{{ $field('description') }}</textarea>
</fieldset>
