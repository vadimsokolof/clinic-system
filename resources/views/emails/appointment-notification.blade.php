@php
    $patient = $appointment->patient;
    $doctor = $appointment->doctor?->user;
    $service = $appointment->service;
@endphp

<p>Hello {{ $patient?->first_name ?? 'patient' }},</p>

@if(in_array($type, ['reminder_24h', 'reminder_2h'], true))
    <p>
        This is a reminder about your upcoming appointment.
        @if($type === 'reminder_24h')
            It starts in about 24 hours.
        @else
            It starts in about 2 hours.
        @endif
    </p>
@else
    <p>
        Your appointment has been {{ $type }}.
    </p>
@endif

<ul>
    <li><strong>Date:</strong> {{ $appointment->starts_at?->format('Y-m-d') }}</li>
    <li><strong>Time:</strong> {{ $appointment->starts_at?->format('H:i') }}</li>
    <li><strong>Doctor:</strong> {{ $doctor?->name ?? '—' }}</li>
    <li><strong>Service:</strong> {{ $service?->name ?? '—' }}</li>
    <li><strong>Status:</strong> {{ ucfirst($appointment->status) }}</li>
</ul>

@if(!empty($appointment->cancel_reason))
<p><strong>Reason:</strong> {{ $appointment->cancel_reason }}</p>
@endif

<p>Clinic System</p>
