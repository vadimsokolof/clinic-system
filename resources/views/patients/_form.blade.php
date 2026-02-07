@php
    $isEdit = isset($patient);
@endphp

<div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px;">
    <div>
        <label class="label" for="last_name">Last name</label>
        <input class="input" id="last_name" name="last_name" value="{{ old('last_name', $patient->last_name ?? '') }}" required>
        @error('last_name')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="first_name">First name</label>
        <input class="input" id="first_name" name="first_name" value="{{ old('first_name', $patient->first_name ?? '') }}" required>
        @error('first_name')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="middle_name">Middle name</label>
        <input class="input" id="middle_name" name="middle_name" value="{{ old('middle_name', $patient->middle_name ?? '') }}">
        @error('middle_name')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="phone">Phone</label>
        <input class="input input-phone" id="phone" name="phone" value="{{ old('phone', $patient->phone ?? '') }}" required>
        @error('phone')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="email">Email</label>
        <input class="input" id="email" name="email" type="email" value="{{ old('email', $patient->email ?? '') }}">
        @error('email')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="birth_date">Birth date</label>
        <input class="input" id="birth_date" name="birth_date" type="date" value="{{ old('birth_date', isset($patient->birth_date) ? $patient->birth_date->format('Y-m-d') : '') }}">
        @error('birth_date')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="source">Source</label>
        <input class="input" id="source" name="source" value="{{ old('source', $patient->source ?? '') }}">
        @error('source')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="external_id">External ID</label>
        <input class="input" id="external_id" name="external_id" value="{{ old('external_id', $patient->external_id ?? '') }}">
        @error('external_id')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="preferred_contact">Preferred contact</label>
        @php
            $preferred = old('preferred_contact', $patient->preferred_contact ?? '');
        @endphp
        <select class="input" id="preferred_contact" name="preferred_contact">
            <option value="">Any</option>
            <option value="email" {{ $preferred === 'email' ? 'selected' : '' }}>Email</option>
            <option value="sms" {{ $preferred === 'sms' ? 'selected' : '' }}>SMS</option>
            <option value="phone" {{ $preferred === 'phone' ? 'selected' : '' }}>Phone</option>
        </select>
        @error('preferred_contact')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="preferred_days">Preferred days</label>
        <input class="input" id="preferred_days" name="preferred_days" value="{{ old('preferred_days', $patient->preferred_days ?? '') }}">
        @error('preferred_days')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="preferred_time">Preferred time</label>
        <input class="input" id="preferred_time" name="preferred_time" value="{{ old('preferred_time', $patient->preferred_time ?? '') }}">
        @error('preferred_time')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
</div>

<div style="margin-top: 16px;">
    <label class="label" for="notes">Notes</label>
    <textarea class="input" id="notes" name="notes" rows="4">{{ old('notes', $patient->notes ?? '') }}</textarea>
    @error('notes')
        <div class="error">{{ $message }}</div>
    @enderror
</div>

<div style="margin-top: 16px;">
    <label>
        <input type="checkbox" name="consent_personal_data" value="1" {{ old('consent_personal_data', $patient->consent_personal_data ?? false) ? 'checked' : '' }}>
        Consent to personal data processing
    </label>
</div>

<div class="row" style="margin-top: 20px;">
    <button class="btn" type="submit">{{ $isEdit ? 'Save' : 'Create' }}</button>
    <a class="btn btn-secondary" href="{{ route('patients.index') }}">Cancel</a>
</div>

<script>
    (function () {
        const input = document.getElementById('phone');
        if (!input) return;

        input.addEventListener('input', function () {
            let v = input.value.replace(/[^\\d+]/g, '');
            if (v.startsWith('00')) v = '+' + v.slice(2);
            if (v.startsWith('8') && v.length >= 10) v = '+7' + v.slice(1);
            input.value = v;
        });
    })();
</script>
