@php
    $isEdit = isset($user) && $user;
@endphp

<div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px;">
    <div>
        <label class="label" for="name">Name</label>
        <input class="input" id="name" name="name" value="{{ old('name', $user->name ?? '') }}" required>
        @error('name')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="email">Email</label>
        <input class="input" id="email" name="email" type="email" value="{{ old('email', $user->email ?? '') }}" required>
        @error('email')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="role">Role</label>
        <select class="input" id="role" name="role" required>
            @foreach(['admin' => 'Admin', 'doctor' => 'Doctor', 'registrar' => 'Registrar'] as $value => $label)
                <option value="{{ $value }}" {{ old('role', $user->role ?? 'registrar') === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('role')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="password">Password {{ $isEdit ? '(leave blank to keep)' : '' }}</label>
        <input class="input" id="password" name="password" type="password" {{ $isEdit ? '' : 'required' }}>
        @error('password')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="row" style="margin-top: 20px;">
    <button class="btn" type="submit">{{ $isEdit ? 'Save' : 'Create' }}</button>
    <a class="btn btn-secondary" href="{{ route('users.index') }}">Cancel</a>
</div>
