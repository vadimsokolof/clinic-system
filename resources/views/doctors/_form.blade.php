@php
    $isEdit = isset($doctor);
@endphp

<div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px;">
    <div>
        <label class="label" for="user_id">User</label>
        <select class="input" id="user_id" name="user_id" required>
            <option value="">Select user</option>
            @foreach($users as $user)
                <option value="{{ $user->id }}" {{ (string) old('user_id', $doctor->user_id ?? '') === (string) $user->id ? 'selected' : '' }}>
                    {{ $user->name }} ({{ $user->email }})
                </option>
            @endforeach
        </select>
        @error('user_id')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="specialty">Specialty</label>
        <input class="input" id="specialty" name="specialty" value="{{ old('specialty', $doctor->specialty ?? '') }}">
        @error('specialty')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="work_days">Work days</label>
        <input class="input" id="work_days" name="work_days" value="{{ old('work_days', $doctor->work_days ?? '') }}">
        @error('work_days')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="work_hours">Work hours</label>
        <input class="input" id="work_hours" name="work_hours" value="{{ old('work_hours', $doctor->work_hours ?? '') }}">
        @error('work_hours')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
</div>

<div style="margin-top: 16px;">
    <label>
        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $doctor->is_active ?? true) ? 'checked' : '' }}>
        Active
    </label>
</div>

<div class="row" style="margin-top: 20px;">
    <button class="btn" type="submit">{{ $isEdit ? 'Save' : 'Create' }}</button>
    <a class="btn btn-secondary" href="{{ route('doctors.index') }}">Cancel</a>
</div>
