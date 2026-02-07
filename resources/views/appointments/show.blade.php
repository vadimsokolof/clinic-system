@extends('layouts.app')

@section('title', 'Appointment')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Appointment</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('appointments.index') }}">Back</a>
            <a class="btn" href="{{ route('appointments.edit', $appointment) }}">Edit</a>
            <a class="btn" href="{{ route('visits.create', ['appointment_id' => $appointment->id]) }}">Create visit</a>
        </div>
    </div>

    <div class="card">
        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;">
            <div><strong>When:</strong> {{ $appointment->starts_at->format('Y-m-d H:i') }}</div>
            <div><strong>Status:</strong> {{ ucfirst($appointment->status) }}</div>
            <div><strong>Patient:</strong>
                @if($appointment->patient)
                    <a href="{{ route('patients.show', $appointment->patient) }}">
                        {{ $appointment->patient->last_name }} {{ $appointment->patient->first_name }}
                    </a>
                @else
                    —
                @endif
            </div>
            <div><strong>Doctor:</strong> {{ $appointment->doctor?->user?->name ?? '—' }}</div>
            <div><strong>Service:</strong> {{ $appointment->service?->name ?? '—' }}</div>
            <div><strong>Ends at:</strong> {{ $appointment->ends_at?->format('Y-m-d H:i') ?? '—' }}</div>
            <div><strong>Created by:</strong> {{ $appointment->createdBy?->name ?? '—' }}</div>
            <div><strong>Updated by:</strong> {{ $appointment->updatedBy?->name ?? '—' }}</div>
        </div>

        <div style="margin-top: 16px;">
            <strong>Cancel reason:</strong>
            <div style="margin-top: 6px;">{{ $appointment->cancel_reason ?? '—' }}</div>
        </div>

        <div style="margin-top: 16px;">
            <strong>Notes:</strong>
            <div style="margin-top: 6px; white-space: pre-wrap;">{{ $appointment->notes ?? '—' }}</div>
        </div>

        @if(auth()->user()->role === 'admin')
            <form method="POST" action="{{ route('appointments.destroy', $appointment) }}" style="margin-top: 20px;">
                @csrf
                @method('DELETE')
                <button class="btn btn-secondary" type="submit" onclick="return confirm('Delete this appointment?')">Delete</button>
            </form>
        @endif
    </div>
@endsection
