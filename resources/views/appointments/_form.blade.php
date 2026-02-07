@php
    $isEdit = isset($appointment);
    $defaults = $defaults ?? [];
@endphp

<div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px;">
    <div>
        <label class="label" for="patient_id">Patient</label>
        <select class="input" id="patient_id" name="patient_id" required>
            <option value="">Select patient</option>
            @foreach($patients as $patient)
                <option value="{{ $patient->id }}" {{ (string) old('patient_id', $appointment->patient_id ?? '') === (string) $patient->id ? 'selected' : '' }}>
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
            <input type="hidden" name="doctor_id" value="{{ $currentDoctor?->id }}">
        @else
            @if(auth()->user()?->role === 'registrar' && $isEdit)
                @php
                    $currentDoctor = $doctors->firstWhere('id', old('doctor_id', $appointment->doctor_id ?? null));
                @endphp
                <div class="input" style="display: flex; align-items: center;">{{ $currentDoctor?->user?->name ?? '—' }}</div>
                <input type="hidden" name="doctor_id" value="{{ $currentDoctor?->id }}">
            @else
                <select class="input" id="doctor_id" name="doctor_id" required>
                    <option value="">Select doctor</option>
                    @foreach($doctors as $doctor)
                        <option value="{{ $doctor->id }}" {{ (string) old('doctor_id', $appointment->doctor_id ?? '') === (string) $doctor->id ? 'selected' : '' }}>
                            {{ $doctor->user?->name ?? '—' }}
                        </option>
                    @endforeach
                </select>
            @endif
        @endif
        @error('doctor_id')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="service_id">Service</label>
        <select class="input" id="service_id" name="service_id">
            <option value="">No service</option>
            @foreach($services as $service)
                <option value="{{ $service->id }}" data-duration="{{ $service->duration_minutes }}" {{ (string) old('service_id', $appointment->service_id ?? '') === (string) $service->id ? 'selected' : '' }}>
                    {{ $service->name }} ({{ $service->duration_minutes }} min)
                </option>
            @endforeach
        </select>
        @error('service_id')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="status">Status</label>
        @php
            $currentStatus = old('status', $appointment->status ?? 'scheduled');
        @endphp
        @if(auth()->user()?->role === 'registrar' && $isEdit)
            <div class="input" style="display: flex; align-items: center;">{{ ucfirst($currentStatus) }}</div>
            <input type="hidden" name="status" value="{{ $currentStatus }}">
        @else
            <select class="input" id="status" name="status" required>
                @foreach(['scheduled' => 'Scheduled', 'moved' => 'Moved', 'canceled' => 'Canceled', 'done' => 'Done'] as $value => $label)
                    <option value="{{ $value }}" {{ $currentStatus === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        @endif
        @error('status')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="starts_at">Start</label>
        <input class="input" id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', isset($appointment->starts_at) ? $appointment->starts_at->format('Y-m-d\TH:i') : ($defaults['starts_at'] ?? '')) }}" required>
        @error('starts_at')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
    <div>
        <label class="label" for="ends_at">End</label>
        <input class="input" id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', isset($appointment->ends_at) ? $appointment->ends_at->format('Y-m-d\TH:i') : '') }}">
        @error('ends_at')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>
</div>

<div style="margin-top: 16px;">
    <label class="label" for="cancel_reason">Cancel reason</label>
    <input class="input" id="cancel_reason" name="cancel_reason" value="{{ old('cancel_reason', $appointment->cancel_reason ?? '') }}">
    @error('cancel_reason')
        <div class="error">{{ $message }}</div>
    @enderror
</div>

<div style="margin-top: 16px;">
    <label class="label" for="notes">Notes</label>
    <textarea class="input" id="notes" name="notes" rows="4">{{ old('notes', $appointment->notes ?? '') }}</textarea>
    @error('notes')
        <div class="error">{{ $message }}</div>
    @enderror
</div>

    <div class="row" style="margin-top: 20px;">
        <button class="btn" type="submit">{{ $isEdit ? 'Save' : 'Create' }}</button>
        <a class="btn btn-secondary" href="{{ route('appointments.index') }}">Cancel</a>
    </div>

    <script>
        (function () {
            const serviceSelect = document.getElementById('service_id');
            const startInput = document.getElementById('starts_at');
            const endInput = document.getElementById('ends_at');

            function updateEnd() {
                const option = serviceSelect?.selectedOptions?.[0];
                const duration = option ? parseInt(option.dataset.duration || '0', 10) : 0;
                const startValue = startInput?.value;
                if (!startValue) return;

                const start = new Date(startValue);
                if (Number.isNaN(start.getTime())) return;
                const minutes = duration || {{ (int) (\App\Models\ClinicSetting::where('key', 'slot_minutes')->value('value') ?? 30) }};
                const end = new Date(start.getTime() + minutes * 60000);
                const pad = (n) => String(n).padStart(2, '0');
                const formatted = `${end.getFullYear()}-${pad(end.getMonth() + 1)}-${pad(end.getDate())}T${pad(end.getHours())}:${pad(end.getMinutes())}`;
                endInput.value = formatted;
            }

            if (serviceSelect) serviceSelect.addEventListener('change', updateEnd);
            if (startInput) startInput.addEventListener('change', updateEnd);
        })();
    </script>
