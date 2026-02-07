@php
    $isEdit = isset($visit);
    $defaults = $defaults ?? [];
@endphp

<div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px;">
    <div>
        <label class="label" for="patient_id">Patient</label>
        <select class="input" id="patient_id" name="patient_id" required>
            <option value="">Select patient</option>
            @foreach($patients as $patient)
                <option value="{{ $patient->id }}" {{ (string) old('patient_id', $visit->patient_id ?? ($defaults['patient_id'] ?? '')) === (string) $patient->id ? 'selected' : '' }}>
                    {{ $patient->last_name }} {{ $patient->first_name }} {{ $patient->middle_name }} ({{ $patient->phone }})
                </option>
            @endforeach
        </select>
        @error('patient_id')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="doctor_id">Doctor</label>
        @if(auth()->user()?->role === 'doctor')
            @php
                $currentDoctor = $doctors->first();
            @endphp
            <div class="input" style="display: flex; align-items: center;">
                {{ $currentDoctor?->user?->name ?? '—' }}
            </div>
            <input type="hidden" name="doctor_id" value="{{ $currentDoctor?->id ?? ($defaults['doctor_id'] ?? '') }}">
        @else
            <select class="input" id="doctor_id" name="doctor_id" required>
                <option value="">Select doctor</option>
                @foreach($doctors as $doctor)
                    <option value="{{ $doctor->id }}" {{ (string) old('doctor_id', $visit->doctor_id ?? ($defaults['doctor_id'] ?? '')) === (string) $doctor->id ? 'selected' : '' }}>
                        {{ $doctor->user?->name ?? '—' }}
                    </option>
                @endforeach
            </select>
        @endif
        @error('doctor_id')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="appointment_id">Appointment (optional)</label>
        <select class="input" id="appointment_id" name="appointment_id">
            <option value="">No appointment</option>
            @foreach($appointments as $appointment)
                <option value="{{ $appointment->id }}" {{ (string) old('appointment_id', $visit->appointment_id ?? ($defaults['appointment_id'] ?? '')) === (string) $appointment->id ? 'selected' : '' }}>
                    #{{ $appointment->id }} — {{ $appointment->starts_at?->format('Y-m-d H:i') }}
                </option>
            @endforeach
        </select>
        @error('appointment_id')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="visited_at">Visited at</label>
        <input class="input" id="visited_at" name="visited_at" type="datetime-local" value="{{ old('visited_at', isset($visit->visited_at) ? $visit->visited_at->format('Y-m-d\TH:i') : ($defaults['visited_at'] ?? '')) }}" required>
        @error('visited_at')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
</div>

<div style="margin-top: 16px;">
    <label class="label" for="notes">Notes</label>
    <textarea class="input" id="notes" name="notes" rows="4">{{ old('notes', $visit->notes ?? '') }}</textarea>
    @error('notes')
        <div class="error">{{ $message }}</div>
    @enderror
</div>

    <div class="row" style="margin-top: 20px;">
        <button class="btn" type="submit">{{ $isEdit ? 'Save' : 'Create' }}</button>
        <a class="btn btn-secondary" href="{{ route('visits.index') }}">Cancel</a>
    </div>
