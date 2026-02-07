@php
    $isEdit = isset($service);
@endphp

<div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px;">
    <div>
        <label class="label" for="name">Name</label>
        <input class="input" id="name" name="name" value="{{ old('name', $service->name ?? '') }}" required>
        @error('name')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="duration_minutes">Duration (minutes)</label>
        <input class="input" id="duration_minutes" name="duration_minutes" type="number" min="5" max="480" value="{{ old('duration_minutes', $service->duration_minutes ?? 30) }}" required>
        @error('duration_minutes')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="price_cents">Price (cents)</label>
        <input class="input" id="price_cents" name="price_cents" type="number" min="0" value="{{ old('price_cents', $service->price_cents ?? '') }}">
        @error('price_cents')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
</div>

<div style="margin-top: 16px;">
    <label>
        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $service->is_active ?? true) ? 'checked' : '' }}>
        Active
    </label>
</div>

<div class="row" style="margin-top: 20px;">
    <button class="btn" type="submit">{{ $isEdit ? 'Save' : 'Create' }}</button>
    <a class="btn btn-secondary" href="{{ route('services.index') }}">Cancel</a>
</div>
